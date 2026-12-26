#!/bin/bash
# Call a site "ability" over HTTP, without installing the MCP server.
#
# Usage:   ./wp.sh <ability-name> '<json parameters>'
# Example: ./wp.sh novamira/execute-php '{"code":"return get_option(\"blogname\");"}'
#
# Reads WP_API_URL, WP_API_USERNAME and WP_API_PASSWORD from the environment.
# Never write credentials in this file.

A="${WP_API_URL:-https://SITE/wp-json/mcp/novamira}"
U="${WP_API_USERNAME:-}"
P="${WP_API_PASSWORD:-}"
SID_FILE="$(dirname "$0")/.mcp-sid"

if [ -z "$U" ] || [ -z "$P" ]; then
  echo "Set WP_API_URL, WP_API_USERNAME and WP_API_PASSWORD." >&2
  exit 1
fi

open_session() {
  H=$(curl -s -D - -o /dev/null --max-time 30 -u "$U:$P" -X POST "$A" \
    -H 'Content-Type: application/json' -H 'Accept: application/json, text/event-stream' \
    -d '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{
         "protocolVersion":"2024-11-05","capabilities":{},
         "clientInfo":{"name":"claude-to-wordpress","version":"1"}}}')
  SID=$(printf '%s' "$H" | grep -i '^mcp-session-id:' | tr -d '\r' | awk '{print $2}')
  [ -z "$SID" ] && { echo "No session id returned." >&2; return 1; }
  printf '%s' "$SID" > "$SID_FILE"
  curl -s -o /dev/null --max-time 20 -u "$U:$P" -X POST "$A" \
    -H 'Content-Type: application/json' -H "Mcp-Session-Id: $SID" \
    -d '{"jsonrpc":"2.0","method":"notifications/initialized"}'
  echo "$SID"
}

[ -s "$SID_FILE" ] && SID=$(cat "$SID_FILE") || SID=$(open_session) || exit 1

call_ability() {
  BODY=$(python3 -c "
import json,sys
print(json.dumps({'jsonrpc':'2.0','id':2,'method':'tools/call','params':{
  'name':'mcp-adapter-execute-ability',
  'arguments':{'ability_name':sys.argv[1],'parameters':json.loads(sys.argv[2])}}}))
" "$1" "$2")
  curl -s --max-time 180 -u "$U:$P" -X POST "$A" \
    -H 'Content-Type: application/json' -H 'Accept: application/json, text/event-stream' \
    -H "Mcp-Session-Id: $SID" -d "$BODY"
}

PARAMS="${2:-}"
[ -n "$PARAMS" ] || PARAMS='{}'
OUT=$(call_ability "$1" "$PARAMS")

# reopen an expired session
if printf '%s' "$OUT" | grep -q 'Missing Mcp-Session-Id\|Invalid session'; then
  SID=$(open_session) || exit 1
  OUT=$(call_ability "$1" "$PARAMS")
fi

# the reply may be text/event-stream: read the "data:" line
printf '%s' "$OUT" | python3 -c "
import json,sys
raw = sys.stdin.read().strip()
for line in raw.splitlines():
    if line.startswith('data:'):
        raw = line[5:].strip()
try:
    d = json.loads(raw)
except Exception:
    print(raw[:900]); sys.exit()
if 'error' in d:
    print('ERROR:', json.dumps(d['error'], ensure_ascii=False)[:700]); sys.exit(1)
for block in d.get('result', {}).get('content', []):
    t = block.get('text', '')
    try:
        print(json.dumps(json.loads(t), ensure_ascii=False, indent=1)[:5000])
    except Exception:
        print(t[:5000])
"
