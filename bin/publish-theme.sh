#!/bin/bash
# Publishes the theme's changed files on the live site, after a confirmation.
# It never touches the database, the uploads or the plugins.
# Setup and use: docs/development/publishing.md
set -euo pipefail
umask 077
export LC_ALL=C # The same sorting for every tool.

theme=themes/mosne-fse
root=$(cd "$(dirname "$0")/.." && pwd)
config="$root/.env.live"

say() { printf '\n%s\n' "$*"; }
fail() { printf '\nStopped: %s\n' "$*" >&2; exit 1; }

mode=publish
case "${1:-}" in
	'') ;;
	--check | --restore) mode=${1#--} ;;
	*) fail "unknown option $1. Use --check, --restore, or no option to publish." ;;
esac

[ -f "$config" ] || fail "there is no .env.live file. Copy bin/env.live.example to .env.live and fill it in."
# shellcheck disable=SC1090
. "$config"
for name in LIVE_SSH LIVE_PATH LOCAL_WP; do
	[ -n "${!name:-}" ] || fail "$name is empty in .env.live."
done

work=$(mktemp -d)
stamp=$(date +%Y%m%d-%H%M%S)
installing=

# --- The live side ------------------------------------------------------------

# BatchMode never asks for a password. An unknown server is refused: the first
# connection is made by hand. All the steps share one connection.
ssh_options=(-o BatchMode=yes -o ConnectTimeout=20 -o ServerAliveInterval=30 -o StrictHostKeyChecking=yes -o LogLevel=ERROR
	-o ControlMaster=auto -o ControlPersist=60 -o "ControlPath=$work/ssh")

# Runs in the live theme's folder. $saves is where the server keeps each
# publication, outside the public folder.
live() {
	local script
	script="set -euo pipefail; umask 022; saves=\$HOME/mosne-publish; cd $(printf '%q' "$LIVE_PATH/wp-content/$theme"); $1"
	ssh "${ssh_options[@]}" "$LIVE_SSH" "bash -lc $(printf '%q' "$script")"
}

# Prints "checksum  path" for each file of a folder, in the same order everywhere.
live_sums='find . -type f ! -name "*.publish-tmp" -exec md5sum {} + | sed "s#  \./#  #"'

empty_cache() {
	live 'wp litespeed-purge all' < /dev/null > /dev/null ||
		say "The cache could not be emptied. Empty it in the LiteSpeed Cache plugin, or visitors keep the old version."
}

# Puts back the files saved on the server. New files are moved out, not deleted.
put_back='
	cd before; find . -type f | while read -r f; do cp "$f" "$theme/$f.publish-tmp"; mv -f "$theme/$f.publish-tmp" "$theme/$f"; done; cd ..
	while read -r f; do [ ! -f "$theme/$f" ] || { mkdir -p "removed/$(dirname "$f")"; mv "$theme/$f" "removed/$f"; }; done < added
	cd ..; mv "$save" "$save.restored"'

finish() {
	local status=$?
	trap - EXIT INT TERM
	if [ -n "$installing" ]; then
		say "The upload did not finish. Putting the old files back..."
		if live "theme=\$PWD; save=publish-theme-$stamp; cd \"\$saves/\$save\"; $put_back" < /dev/null; then
			empty_cache
			say "mosne.it has its old files again."
		else
			say "The old files could not be put back. They are on the server in ~/mosne-publish/publish-theme-$stamp/before, and on this Mac in $backup."
		fi
	fi
	ssh "${ssh_options[@]}" -O exit "$LIVE_SSH" > /dev/null 2>&1 || true
	rm -rf "$work"
	exit "$status"
}
trap finish EXIT
trap 'exit 130' INT TERM

confirm() {
	local answer=
	printf '\n%s Type yes to continue: ' "$1"
	read -r answer || true
	[ "$answer" = yes ] || fail "nothing was changed on the live site."
}

live 'test -f style.css && test -f ../../../wp-config.php && command -v wp > /dev/null' < /dev/null ||
	fail "can't reach the live theme. Check that your IP address is authorized in cPanel, then LIVE_SSH and LIVE_PATH."
home=$(live 'wp option get home --skip-plugins --skip-themes' < /dev/null | tail -1)

# --- Undo the last publication ------------------------------------------------

if [ "$mode" = restore ]; then
	save=$(live 'ls -1 "$saves" | grep -E "^publish-theme-[0-9]+-[0-9]+$" | tail -1 || true' < /dev/null)
	[ -n "$save" ] || fail "there is no publication to undo."
	live "cd \"\$saves/$save/new\"; $live_sums" < /dev/null | sort -k 2 > "$work/published"
	live "$live_sums" < /dev/null > "$work/live"
	while read -r line; do
		grep -qxF "$line" "$work/live" ||
			fail "${line#*  } changed on the live site after this publication. Put back by hand what you need, from ~/mosne-publish/$save/before on the server."
	done < "$work/published"
	say "This puts back $home as it was before ${save#publish-theme-}:"
	sed 's/^[^ ]*  /  /' "$work/published"
	confirm "Undo this publication on $home?"
	live "theme=\$PWD; save=$save; cd \"\$saves/\$save\"; $put_back" < /dev/null
	empty_cache
	say "Done. $home has its old files again. The files on this Mac did not change."
	exit 0
fi

# --- Compare ------------------------------------------------------------------

cd "$root"
git fetch --quiet origin main || fail "can't reach GitHub to check that this folder is up to date."
git merge-base --is-ancestor origin/main HEAD ||
	fail "this folder misses changes that are on main. Publishing would undo them on the live site. Update the folder first."

say "Building the theme..."
npm run build --workspace "$theme" > "$work/build.log" 2>&1 || { tail -30 "$work/build.log" >&2; fail "the build failed."; }

# The files Git knows or would add: nothing it ignores.
cd "$root/$theme"
git ls-files --cached --others --exclude-standard | sort -u | while read -r file; do
	[ ! -f "$file" ] || printf '%s  %s\n' "$(md5 -q "$file")" "$file"
done > "$work/mac"
live "$live_sums" < /dev/null > "$work/live"
[ -s "$work/live" ] || fail "can't list the files of the live theme."

grep -vxFf "$work/live" "$work/mac" | sed 's/^[^ ]*  //' > "$work/changed" || true
sed 's/^[^ ]*  //' "$work/mac" | sort > "$work/mac-names"
sed 's/^[^ ]*  //' "$work/live" | sort > "$work/live-names"
comm -23 "$work/changed" "$work/live-names" > "$work/added" 2> /dev/null || true
grep -vxFf "$work/added" "$work/changed" > "$work/replaced" || true
comm -13 "$work/mac-names" "$work/live-names" > "$work/only-live"

if [ -s "$work/only-live" ]; then
	say "Only on the live site. This command leaves them there:"
	sed 's/^/  /' "$work/only-live"
fi
if [ ! -s "$work/changed" ]; then
	say "Nothing to publish: the live theme has the same files as this Mac."
	exit 0
fi

# The copy of the live files on this Mac.
mkdir "$work/before"
if [ -s "$work/replaced" ]; then
	live 'tar cf - -T -' < "$work/replaced" | tar xf - -C "$work/before"
fi

warnings=
say "To publish on $home:"
while read -r file; do
	note=
	git diff --quiet HEAD -- "$file" && git ls-files --error-unmatch "$file" > /dev/null 2>&1 || note=' (not committed yet)'
	if grep -qxF "$file" "$work/added"; then
		printf '  new      %s%s\n' "$file" "$note"
		continue
	fi
	printf '  changed  %s%s\n' "$file" "$note"
	# A live version that was never in Git was edited on the server.
	git cat-file -e "$(git hash-object "$work/before/$file")" 2> /dev/null ||
		warnings="$warnings
  $file was edited directly on the live site. Publishing replaces that edit."
done < "$work/changed"

# A copy saved in the Site Editor wins over the theme's file.
saved=$(live "wp post list --post_type=wp_template,wp_template_part --post_status=publish --field=post_name --skip-plugins" < /dev/null)
while read -r file; do
	case "$file" in
		templates/*.html | parts/*.html)
			if grep -qxF "$(basename "$file" .html)" <<< "$saved"; then
				warnings="$warnings
  $file has a copy saved in the live Site Editor. The page shows that copy, not this file."
			fi ;;
	esac
done < "$work/changed"
[ -z "$warnings" ] || say "Look at this first:$warnings"

say "Differences, without the built files in dist/:"
while read -r file; do
	case "$file" in dist/*) continue ;; esac
	if [ -f "$work/before/$file" ]; then old="$work/before/$file"; else old=/dev/null; fi
	diff -u -L "live: $file" -L "this Mac: $file" "$old" "$file" || true
done < "$work/changed"

if [ "$mode" = check ]; then
	say "This was only a preview. Nothing was changed on the live site."
	exit 0
fi

confirm "Publish these $(wc -l < "$work/changed" | tr -d ' ') files on $home?"

# --- Publish ------------------------------------------------------------------

backup="$(dirname "$LOCAL_WP")/backups/live-theme/$stamp"
mkdir -p "$backup"
cp -R "$work/before/." "$backup/"

say "Uploading next to the site, and checking the files there..."
COPYFILE_DISABLE=1 tar --no-xattrs -cf - -T "$work/changed" |
	live "theme=\$PWD; save=\"\$saves/upload-$stamp\"; mkdir -p \"\$saves\"; mkdir \"\$save\" \"\$save/new\" \"\$save/before\"; : > \"\$save/added\"
		tar xf - -C \"\$save/new\"; cd \"\$save/new\"
		find . -name '*.php' | while read -r f; do php -l \"\$f\" > /dev/null; done
		find . -type f | while read -r f; do
			if [ -f \"\$theme/\$f\" ]; then mkdir -p \"../before/\$(dirname \"\$f\")\"; cp \"\$theme/\$f\" \"../before/\$f\"; else echo \"\$f\" >> ../added; fi
		done" ||
	fail "the files did not arrive complete, or a PHP file has an error. Nothing was changed on the live site."

live "cd \"\$saves/upload-$stamp/new\"; $live_sums" < /dev/null | sort > "$work/arrived"
grep -vxFf "$work/live" "$work/mac" | sort | cmp -s - "$work/arrived" ||
	fail "the files that arrived are not the same as on this Mac. Nothing was changed on the live site."
live "$live_sums" < /dev/null | sort > "$work/live-now"
sort "$work/live" | cmp -s - "$work/live-now" ||
	fail "someone changed the live theme in the meantime. Nothing was changed by this command: run it again."

say "Putting them in place..."
live "cd \"\$saves\"; mv upload-$stamp publish-theme-$stamp" < /dev/null
installing=1
live "theme=\$PWD; cd \"\$saves/publish-theme-$stamp/new\"
	find . -type f | while read -r f; do
		mkdir -p \"\$theme/\$(dirname \"\$f\")\"; cp \"\$f\" \"\$theme/\$f.publish-tmp\"; chmod 644 \"\$theme/\$f.publish-tmp\"; mv -f \"\$theme/\$f.publish-tmp\" \"\$theme/\$f\"
	done" < /dev/null
live "$live_sums" < /dev/null > "$work/live-now"
while read -r line; do
	grep -qxF "$line" "$work/live-now" || fail "${line#*  } is not right on the live site."
done < "$work/arrived"
empty_cache

code=$(curl -s -o "$work/page" -w '%{http_code}' --max-time 30 "$home/" || true)
case "$code" in
	5*) fail "the home page answers with error $code." ;;
	200) ! grep -qi 'there has been a critical error' "$work/page" || fail "the home page shows a critical error." ;;
	*) say "The home page could not be checked from here (answer: $code). Open it in a browser now." ;;
esac
installing=

say "Published on $home. The old files are on this Mac in $backup.
Check the site on desktop and phone sizes. To go back: npm run publish-theme -- --restore
Then open a pull request, so that main matches the live site."
