#!/bin/bash
# Publishes pages, posts, works and synced patterns from the local site on the
# live site, after a confirmation. Only the items you name, with the patterns and
# the new images they use. It never imports a database.
# Setup and use: docs/development/publishing.md
root=$(cd "$(dirname "$0")/.." && pwd)
live_folder='' # live() runs in the live site's folder.
. "$root/bin/publish-shared.sh"

mode=publish
items=()
for argument in "$@"; do
	case "$argument" in
		--check | --restore | --list) mode=${argument#--} ;;
		-*) fail "unknown option $argument. Use --list, --check, --restore, or only the address of a page." ;;
		*) items+=("$argument") ;;
	esac
done
[ "$mode" != publish ] && [ "$mode" != check ] || [ ${#items[@]} -gt 0 ] ||
	fail "name what to publish, such as: npm run publish-content -- contact
To see what is different between the two sites: npm run publish-content -- --list"

helper="$root/bin/publish-content.php"
applying=

finish() {
	local status=$?
	trap - EXIT INT TERM
	if [ -n "$applying" ]; then
		say "The publication did not finish. Putting the old texts back..."
		if live "save=\$saves/upload-content-$stamp; [ ! -f \"\$save/before.json\" ] || wp eval-file \"\$save/publish-content.php\" undo \"\$save\"" < /dev/null > /dev/null; then
			empty_cache
			say "mosne.it has its old texts again."
		else
			say "The old texts could not be put back by this command. Use the revisions of each item in the live editor. The old version is also on the server, in ~/mosne-publish/upload-content-$stamp/before.json."
		fi
	fi
	close_connection
	exit "$status"
}
trap finish EXIT
trap 'exit 130' INT TERM

live 'test -f wp-config.php && command -v wp > /dev/null' < /dev/null ||
	fail "can't reach the live site. Check that your IP address is authorized in cPanel, then LIVE_SSH and LIVE_PATH."
home=$(live 'wp option get home --skip-plugins --skip-themes' < /dev/null | tail -1)

# --- Undo the last publication ------------------------------------------------

if [ "$mode" = restore ]; then
	save=$(live 'ls -1 "$saves" | grep -E "^publish-content-[0-9]+-[0-9]+$" | tail -1 || true' < /dev/null)
	[ -n "$save" ] || fail "there is no publication to undo."
	say "This puts back the texts of $home as they were before ${save#publish-content-}:"
	live "cat \"\$saves/$save/titles\"" < /dev/null
	say "New items go to the Trash. New images are removed from the live Media Library, and stay on this Mac."
	confirm "Undo this publication on $home?"
	live "wp eval-file \"\$saves/$save/publish-content.php\" undo \"\$saves/$save\" && mv \"\$saves/$save\" \"\$saves/$save.restored\"" < /dev/null | sed -n '/image/s/^/  /p' ||
		fail "the publication was not undone."
	empty_cache
	say "Done. $home has its old texts again. The local site did not change."
	exit 0
fi

# --- Compare ------------------------------------------------------------------

on_local() { "$LOCAL_WP" eval-file "$helper" "$@" 2> "$work/errors" | tail -1; }
on_live() {
	local arguments
	arguments=$(printf ' %q' "$@")
	live "wp eval-file -$arguments" < "$helper" | tail -1
}

action=export
[ "$mode" != list ] || action=list
on_local "$action" "$home" ${items[@]+"${items[@]}"} > "$work/local.json" && [ -s "$work/local.json" ] ||
	fail "the local site doesn't answer. Start it in Local first. $(tail -3 "$work/errors")"
local_url=$(node -p 'JSON.parse(require("fs").readFileSync(process.argv[1])).home' "$work/local.json")
case "$local_url" in
	http://localhost* | http://127.0.0.1* | http://*.local | https://*.local) ;;
	*) fail "the site to publish from is $local_url, which is not a local address." ;;
esac

if [ "$mode" = list ]; then
	on_live list "$home" > "$work/live.json"
	say "Published on the local site and different on $home:"
	node "$root/bin/publish-content.mjs" list "$work/local.json" "$work/live.json"
	exit 0
fi

unknown=$(node -p 'JSON.parse(require("fs").readFileSync(process.argv[1])).unknown.join(", ")' "$work/local.json")
[ -z "$unknown" ] || fail "no published page, post, work or synced pattern on the local site for: $unknown."
names=()
while read -r name; do names+=("$name"); done < <(node -p 'Object.keys(JSON.parse(require("fs").readFileSync(process.argv[1])).items).join("\n")' "$work/local.json")
on_live export "$home" "${names[@]}" > "$work/live.json"

status=0
node "$root/bin/publish-content.mjs" compare "$work/local.json" "$work/live.json" "$work" || status=$?
[ ! -s "$work/warnings" ] || { say "Look at this first:"; cat "$work/warnings"; }
case $status in
	0) ;;
	3) say "Nothing to publish: the texts are the same on both sites."; exit 0 ;;
	*) exit "$status" ;;
esac

say "To publish on $home. [-Old words-] and {+new words+}:"
: > "$work/titles"
for title in "$work"/new/*.title; do
	file=$(basename "$title" .title)
	printf '\n== %s\n' "$(cat "$title")"
	printf '  %s\n' "$(cat "$title")" >> "$work/titles"
	(cd "$work" && git diff --no-index --no-color --word-diff=plain --unified=0 "old/$file" "new/$file" || true) | sed -e '1,/^+++/d' -e '/^@@/d'
done

mkdir "$work/images"
if [ -s "$work/needs" ]; then
	needs=()
	while read -r need; do needs+=("$need"); done < "$work/needs"
	live "wp eval-file - missing$(printf ' %q' "${needs[@]}")" < "$helper" | sed '/^$/d' > "$work/missing"
	sed -n 's/^image	//p' "$work/missing" > "$work/missing-images"
	if grep -q '^other	' "$work/missing"; then
		say "Not on the live site yet:"
		sed -n 's/^other	/  /p' "$work/missing"
		fail "add that on $home first, or name it in the same command if it is new on the local site. Nothing was changed on the live site."
	fi
	if [ -s "$work/missing-images" ]; then
		images=()
		while read -r image; do images+=("$image"); done < "$work/missing-images"
		on_local images "${images[@]}" > "$work/images.json"
		say "New images to upload:"
		node "$root/bin/publish-content.mjs" images "$work/images.json" "$work/missing-images" "$work" | tee "$work/images-list"
		sed 's/^  /  New image: /; s/, alternative text.*//' "$work/images-list" >> "$work/titles"
	fi
fi

word=yes
if [ -s "$work/edited" ]; then
	word=replace
	say "CAREFUL: the live text of these items was never on this Mac, so someone edited it on $home. Publishing replaces that edit:"
	cat "$work/edited"
fi
if [ "$mode" = check ]; then
	say "This was only a preview. Nothing was changed on the live site."
	exit 0
fi

confirm "Publish this on $home?" "$word"

# --- Publish ------------------------------------------------------------------

cp "$helper" "$work/publish-content.php"
COPYFILE_DISABLE=1 tar --no-xattrs -cf - -C "$work" new.json titles publish-content.php images |
	live "save=\$saves/upload-content-$stamp; mkdir -p \"\$saves\"; mkdir -m 700 \"\$save\"; tar xf - -C \"\$save\"" ||
	fail "the texts did not arrive. Nothing was changed on the live site."
applying=1
status=0
answer=$(live "save=\$saves/upload-content-$stamp; wp eval-file \"\$save/publish-content.php\" apply \"\$save\"" < /dev/null) || status=$?
if [ "$status" = 1 ]; then
	applying= # It says why above, and has put back what it had changed.
	fail "the texts were not published."
fi
[ "$status" = 0 ] && grep -qx published <<< "$answer" || fail "no clear answer from the live site."
backup="$(dirname "$LOCAL_WP")/backups/live-content/$stamp"
mkdir -p "$backup"
live "cat \"\$saves/upload-content-$stamp/before.json\"" < /dev/null > "$backup/before.json"
empty_cache
check_page "$(cat "$work/url")"
live "cd \"\$saves\"; mv upload-content-$stamp publish-content-$stamp" < /dev/null
applying=

say "Published: $(cat "$work/url")
The old texts are on this Mac in $backup, and in the revisions of each item.
Check the page on desktop and phone sizes. To go back: npm run publish-content -- --restore"
