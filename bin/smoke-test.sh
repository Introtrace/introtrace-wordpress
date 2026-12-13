#!/usr/bin/env bash
# Behaviour checks against the running test site (bin/wp-env.sh up).
# Covers what the unit tests can't: the head hook, the settings screen and its
# validation, feeds, and uninstall. Exits non-zero if anything fails.
set -uo pipefail
cd "$(dirname "$0")/.."

PORT="${PORT:-9400}"
BASE="http://127.0.0.1:$PORT"
STATE=.wp-env
JAR="$STATE/cookies.txt"
GOOD_ORG="3f2c9a10-7b5e-4d2e-9a43-5c1d2e8f7a90"
fail=0
pass=0

ok()  { pass=$((pass + 1)); }
bad() { fail=$((fail + 1)); echo "FAIL: $1"; }
expect() { if [ "$2" = "$3" ]; then ok; else bad "$1 (expected '$3', got '$2')"; fi; }

tags()   { curl -s "$BASE/" | grep -o 'id="introtrace-bootstrap"' | wc -l | tr -d ' '; }
urlin()  { curl -s "$BASE/" | grep -o '"https://[^"]*cid=[^"]*"' | head -1 | tr -d '"'; }
wpc()    { bin/wp-env.sh wp "$@" 2>&1; }
save() { # $1=enabled(1|""), $2=org, $3=host
	local page nonce args
	page=$(curl -s -b "$JAR" "$BASE/wp-admin/options-general.php?page=introtrace")
	nonce=$(echo "$page" | grep -o 'name="_wpnonce" value="[a-z0-9]*"' | head -1 | sed 's/.*value="//;s/"//')
	args=(--data-urlencode "option_page=introtrace" --data-urlencode "action=update" --data-urlencode "_wpnonce=$nonce"
		--data-urlencode "_wp_http_referer=/wp-admin/options-general.php?page=introtrace"
		--data-urlencode "introtrace_settings[org_id]=$2" --data-urlencode "introtrace_settings[host]=$3")
	[ -n "$1" ] && args+=(--data-urlencode "introtrace_settings[enabled]=1")
	curl -s -L -b "$JAR" -c "$JAR" -o "$STATE/save.html" "${args[@]}" "$BASE/wp-admin/options.php"
}

echo "WordPress $(wpc core version | tail -1), PHP $(docker exec introtrace-wpt-wp php -r 'echo PHP_VERSION;')"

# Configure through WP-CLI, then look at the public page.
wpc option update introtrace_settings "{\"enabled\":true,\"org_id\":\"$GOOD_ORG\",\"host\":\"cdn.introtrace.com\"}" --format=json >/dev/null
expect "script printed once" "$(tags)" "1"
expect "default script url" "$(urlin)" "https://cdn.introtrace.com/?cid=$GOOD_ORG"

curl -s "$BASE/" >"$STATE/front.html"
python3 - "$STATE/front.html" "$GOOD_ORG" <<'PY' || bad "head output checks"
import json, re, sys
html = open(sys.argv[1]).read()
head = html[html.index('<head'):html.index('</head>')]
m = re.search(r'<script[^>]*id="introtrace-bootstrap"[^>]*>(.*?)</script>', head, re.S)
assert m, "no script in head"
fx = json.load(open('tests/fixtures/snippets.json'))
exp = fx["https://cdn.introtrace.com/?cid=" + sys.argv[2]]
assert m.group(1).strip() == exp, "body differs from dashboard snippet"
pos = head.rfind('<script', 0, head.index('id="introtrace-bootstrap"'))
before = re.findall(r'<(?:script|link|style)\b', head[:pos])
assert not before, "found %d script/link/style tags before ours" % len(before)
tag = re.search(r'<script[^>]*id="introtrace-bootstrap"[^>]*>', head).group(0)
for a in ('data-cfasync="false"', 'data-no-optimize="1"', 'data-no-defer="1"', 'nowprocket', 'data-no-delay-js'):
    assert a in tag, "missing optimizer opt-out: " + a
PY
[ $? -eq 0 ] && ok

expect "no script in RSS feed" "$(curl -s "$BASE/?feed=rss2" | grep -c introtrace-bootstrap)" "0"
expect "no script on login page" "$(curl -s "$BASE/wp-login.php" | grep -c introtrace-bootstrap)" "0"

# Sign in to the throwaway site.
curl -s -c "$JAR" -b "$JAR" -o /dev/null "$BASE/wp-login.php"
curl -s -c "$JAR" -b "$JAR" -o /dev/null -H "Cookie: wordpress_test_cookie=WP%20Cookie%20check" \
	--data-urlencode "log=admin" --data-urlencode "pwd=$(cat "$STATE/admin.pw")" --data-urlencode "wp-submit=Log In" \
	--data-urlencode "redirect_to=$BASE/wp-admin/" --data-urlencode "testcookie=1" "$BASE/wp-login.php"

page=$(curl -s -b "$JAR" "$BASE/wp-admin/options-general.php?page=introtrace")
expect "settings screen shows saved org id" "$(echo "$page" | grep -o 'introtrace_settings\[org_id\]" value="[^"]*"' | sed 's/.*value="//;s/"//')" "$GOOD_ORG"
expect "recovery domain shows empty when it is the default" "$(echo "$page" | grep -o 'introtrace_settings\[host\]" value="[^"]*"' | sed 's/.*value="//;s/"//')" ""
expect "recovery domain is marked optional" "$(echo "$page" | grep -c '(optional)')" "1"
expect "settings screen reports active" "$(echo "$page" | grep -c 'The script is active on your public pages')" "1"
expect "settings screen previews the script" "$(echo "$page" | grep -c 'readonly="readonly"')" "1"
if [ "$(curl -s -b "$JAR" "$BASE/wp-admin/privacy-policy-guide.php" | grep -c 'Introtrace')" -ge 1 ]; then ok; else bad "privacy guide includes suggested text"; fi

save 1 "bad id!" "cdn.introtrace.com"
expect "invalid org id is rejected" "$(grep -c 'does not look like an Introtrace organization ID' "$STATE/save.html")" "1"
expect "invalid org id keeps old value" "$(grep -o 'introtrace_settings\[org_id\]" value="[^"]*"' "$STATE/save.html" | sed 's/.*value="//;s/"//')" "$GOOD_ORG"

save 1 "$GOOD_ORG" "t.example.com/path"
expect "invalid host is rejected" "$(grep -c 'does not look like a valid hostname' "$STATE/save.html")" "1"

save 1 "abc_123-XYZ" "https://T.Example.com/"
expect "custom host and org id take effect" "$(urlin)" "https://t.example.com/?cid=abc_123-XYZ"

save "" "abc_123-XYZ" "t.example.com"
expect "switching off removes the script" "$(tags)" "0"

save 1 "" "t.example.com"
expect "empty org id prints nothing" "$(tags)" "0"
expect "empty org id shows the inactive notice" "$(grep -c 'The script is not active' "$STATE/save.html")" "1"

save 1 "$GOOD_ORG" ""
expect "restoring defaults brings the script back" "$(urlin)" "https://cdn.introtrace.com/?cid=$GOOD_ORG"

# Pasting the whole dashboard script fills in the ID and host.
PASTED=$(python3 -c 'import json; print("<script>" + json.load(open("tests/fixtures/snippets.json"))["https://t.example.com/?cid=abc_123-XYZ"] + "</script>")')
save 1 "$PASTED" ""
expect "pasted script sets org id and host" "$(urlin)" "https://t.example.com/?cid=abc_123-XYZ"
expect "pasted script is not stored as the id" "$(grep -o 'introtrace_settings\[org_id\]" value="[^"]*"' "$STATE/save.html" | sed 's/.*value="//;s/"//')" "abc_123-XYZ"

save 1 "$GOOD_ORG" ""

# Uninstall cleanup.
wpc eval 'define("WP_UNINSTALL_PLUGIN", true); include WP_PLUGIN_DIR . "/introtrace/uninstall.php"; echo get_option("introtrace_settings", "REMOVED");' | grep -q REMOVED && ok || bad "uninstall removes the option"

rm -f "$STATE/front.html" "$STATE/save.html" "$JAR"
errors=$(docker logs introtrace-wpt-wp 2>&1 | grep -ciE 'PHP (Warning|Notice|Fatal|Deprecated)|Uncaught')
expect "no PHP warnings or errors logged" "$errors" "0"

echo "$pass passed, $fail failed"
[ "$fail" -eq 0 ]
