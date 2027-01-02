# Shared by publish-theme.sh and publish-content.sh: settings, connection, questions.
# Each of them sets $root and $live_folder, the folder of the site where live() runs.
set -euo pipefail
umask 077
export LC_ALL=C # The same sorting for every tool.

config="$root/.env.live"

say() { printf '\n%s\n' "$*"; }
fail() { printf '\nStopped: %s\n' "$*" >&2; exit 1; }

[ -f "$config" ] || fail "there is no .env.live file. Copy bin/env.live.example to .env.live and fill it in."
# shellcheck disable=SC1090
. "$config"
for name in LIVE_SSH LIVE_PATH LOCAL_WP; do
	[ -n "${!name:-}" ] || fail "$name is empty in .env.live."
done

work=$(mktemp -d)
stamp=$(date +%Y%m%d-%H%M%S)

# BatchMode never asks for a password. An unknown server is refused: the first
# connection is made by hand. All the steps share one connection.
ssh_options=(-o BatchMode=yes -o ConnectTimeout=20 -o ServerAliveInterval=30 -o StrictHostKeyChecking=yes -o LogLevel=ERROR
	-o ControlMaster=auto -o ControlPersist=60 -o "ControlPath=$work/ssh")

# $saves is where the server keeps each publication, outside the public folder.
live() {
	local script
	script="set -euo pipefail; umask 022; saves=\$HOME/mosne-publish; cd $(printf '%q' "$LIVE_PATH$live_folder"); $1"
	ssh "${ssh_options[@]}" "$LIVE_SSH" "bash -lc $(printf '%q' "$script")"
}

close_connection() {
	ssh "${ssh_options[@]}" -O exit "$LIVE_SSH" > /dev/null 2>&1 || true
	rm -rf "$work"
}

empty_cache() {
	live 'wp litespeed-purge all' < /dev/null > /dev/null ||
		say "The cache could not be emptied. Empty it in the LiteSpeed Cache plugin, or visitors keep the old version."
}

# confirm "Question?" [word to type]
confirm() {
	local answer= word=${2:-yes}
	printf '\n%s Type %s to continue: ' "$1" "$word"
	read -r answer || true
	[ "$answer" = "$word" ] || fail "nothing was changed on the live site."
}

# Stops if a page of the live site shows an error.
check_page() {
	local code
	code=$(curl -s -o "$work/page" -w '%{http_code}' --max-time 30 "$1" || true)
	case "$code" in
		5*) fail "$1 answers with error $code." ;;
		200) ! grep -qi 'there has been a critical error' "$work/page" || fail "$1 shows a critical error." ;;
		*) say "$1 could not be checked from here (answer: $code). Open it in a browser now." ;;
	esac
}
