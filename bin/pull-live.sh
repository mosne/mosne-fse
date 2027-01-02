#!/bin/bash
# Copies the live site's database and uploads to the local site. One way only:
# on the live server it reads, and never writes.
# Setup and use: docs/development/pull-live.md
set -euo pipefail
umask 077

root=$(cd "$(dirname "$0")/.." && pwd)
config="$root/.env.live"

say() { printf '\n%s\n' "$*"; }
fail() { printf '\nStopped: %s\n' "$*" >&2; exit 1; }

mode=all
case "${1:-}" in
	'') ;;
	--check | --db | --uploads | --restore) mode=${1#--} ;;
	*) fail "unknown option $1. Use --check, --db, --uploads, --restore, or no option for everything." ;;
esac

[ -f "$config" ] || fail "there is no .env.live file. Copy bin/env.live.example to .env.live and fill it in."
# shellcheck disable=SC1090
. "$config"
for name in LIVE_SSH LIVE_PATH LOCAL_WP; do
	[ -n "${!name:-}" ] || fail "$name is empty in .env.live."
done
[ -x "$LOCAL_WP" ] || fail "LOCAL_WP does not point to an executable file."

backups="$(dirname "$LOCAL_WP")/backups"
mkdir -p "$backups"

# --- The local side -----------------------------------------------------------

# Without plugins and themes, so that their code can't react to the import.
wp() { "$LOCAL_WP" "$@" --skip-plugins --skip-themes; }

local_url=$(wp option get home) || fail "the local site doesn't answer. Start it in Local first."
# The database about to be replaced must be a local one.
case "$local_url" in
	http://localhost* | http://127.0.0.1* | http://*.local | https://*.local) ;;
	*) fail "the site to overwrite is $local_url, which is not a local address." ;;
esac

save_local() {
	local prefix file
	prefix=$(wp config get table_prefix)
	file="$backups/$(date +%Y%m%d-%H%M%S).$prefix.sql"
	wp db export "$file" --default-character-set=utf8mb4 --quiet # Keeps emojis.
	echo "$file"
}

load_backup() {
	local name
	name=$(basename "$1" .sql)
	wp db reset --yes --quiet
	wp config set table_prefix "${name#*.}" --quiet
	wp db import "$1" --quiet
}

if [ "$mode" = restore ]; then
	last=$(ls -1 "$backups"/*.sql 2> /dev/null | tail -1)
	[ -n "$last" ] || fail "there is no backup in $backups."
	load_backup "$last"
	say "Restored the local database from $last."
	exit 0
fi

# --- The live side: read only -------------------------------------------------

# BatchMode never asks for a password. An unknown server is refused: the first
# connection is made by hand.
ssh_options=(-o BatchMode=yes -o ConnectTimeout=20 -o StrictHostKeyChecking=yes)
quoted_path=$(printf '%q' "$LIVE_PATH")

# A login shell, so that wp is found. Every command sent through here only reads,
# and skips the live site's plugins and themes.
live() {
	ssh "${ssh_options[@]}" "$LIVE_SSH" "bash -lc $(printf '%q' "cd $quoted_path && $1")"
}

live 'test -f wp-config.php && command -v wp > /dev/null' ||
	fail "can't reach the live site. Check that your IP address is authorized in cPanel, then LIVE_SSH and LIVE_PATH."
live_prefix=$(live 'wp config get table_prefix --skip-plugins --skip-themes' | tail -1)
[[ $live_prefix =~ ^[A-Za-z0-9_]+$ ]] || fail "can't read the live site's table prefix."

if [ "$mode" = check ]; then
	live 'wp db size --human-readable; du -sh wp-content/uploads'
	say "The connection works. Nothing was copied."
	exit 0
fi

pull_database() {
	local dump clean saved plugins home siteurl address host tables

	say "Reading the live database..."
	dump="$backups/live.tmp"
	clean="$backups/live-clean.tmp"
	# shellcheck disable=SC2064
	trap "rm -f '$dump' '$clean'" EXIT
	# Security logs and visitor statistics stay on the server.
	tables=$(live 'wp db tables --all-tables-with-prefix --skip-plugins --skip-themes') ||
		fail "can't list the live site's tables. The local site was not changed."
	tables=$(grep -E "^${live_prefix}(itsec_|burst_|wp_2fa_|litespeed_|actionscheduler_logs)" <<< "$tables" | paste -sd, - || true)
	live "wp db export - --single-transaction ${tables:+--exclude_tables=$tables} --skip-plugins --skip-themes" > "$dump"
	tail -c 300 "$dump" | grep -q 'Dump completed' ||
		fail "the copy of the live database is incomplete. The local site was not changed."

	# MariaDB, often used by hosts, writes two things that Local's MySQL refuses.
	LC_ALL=C sed -E \
		-e '1,5{/^\/\*M?!999999/d;}' \
		-e '/^(\) ENGINE|  `|CREATE |\/\*!)/s/utf8mb4_uca1400(_[a-z0-9]+)*_ci/utf8mb4_unicode_520_ci/g' \
		"$dump" > "$clean"

	saved=$(save_local)
	plugins=$(wp option get active_plugins --format=json)

	say "Replacing the local database (backup: $saved)..."
	if ! {
		wp db reset --yes --quiet &&
			wp config set table_prefix "$live_prefix" --quiet &&
			wp db import "$clean" --quiet &&
			home=$(wp option get home) &&
			siteurl=$(wp option get siteurl)
	}; then
		load_backup "$saved"
		fail "the import failed. The local database is back as it was."
	fi

	say "Adapting it to $local_url..."
	for address in "$home" "$siteurl"; do
		host=${address#*://}
		[ "$address" != "$local_url" ] || continue
		for from in "https://$host" "http://$host"; do
			wp search-replace "$from" "$local_url" --all-tables-with-prefix --skip-columns=guid --quiet
			# The same address inside JSON, as some blocks and plugins store it.
			wp search-replace "${from//\//\\/}" "${local_url//\//\\/}" --all-tables-with-prefix --skip-columns=guid --quiet
		done
	done
	# The plugins of this Mac, not those of the server.
	wp option update active_plugins "$plugins" --format=json --quiet
	wp option update blog_public 0 --quiet
	# Keys that open the live site have no use here.
	wp eval 'global $wpdb; $wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key IN ( \"session_tokens\", \"_application_passwords\" ) OR meta_key LIKE \"wp\\\\_2fa\\\\_%\"" );'
	wp cache flush --quiet
	"$LOCAL_WP" rewrite flush --quiet

	# Keeps the five latest backups.
	ls -1 "$backups"/*.sql | sort -r | tail -n +6 | while read -r old; do rm -f "$old"; done
	say "Database copied. Sign in to the local site with your mosne.it username and password."
}

pull_uploads() {
	say "Copying new and changed uploads..."
	mkdir -p "$root/uploads"
	# Files that only exist on this Mac stay: there is no --delete.
	if ! rsync -az --stats -e "ssh ${ssh_options[*]}" \
		--exclude='*.php' --exclude='*.sql*' --exclude='*.log' --exclude='*.zip' --exclude='*.wpress' \
		--exclude='/ithemes-security/' --exclude='/burst/' --exclude='/cache/' \
		"$LIVE_SSH:$quoted_path/wp-content/uploads/" "$root/uploads/"; then
		fail "the copy of the uploads was interrupted. Run it again: it continues where it stopped."
	fi
	say "Uploads copied."
}

[ "$mode" = uploads ] || pull_database
[ "$mode" = db ] || pull_uploads
