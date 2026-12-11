#!/usr/bin/env bash
#
# Probe the live WAF: one benign request plus three PHP-tag payloads,
# each carried in the User-Agent header. Prints the HTTP status per case.
#
# It tests whatever rule is currently live. If you just edited rules.conf,
# run refresh_waf.sh first.

TARGET="${TARGET:-http://localhost:8080}"

# Send one request with the payload as User-Agent; print "<status>  <label>".
probe() {
    local code
    code=$(curl -s -o /dev/null -w '%{http_code}' -A "$1" "$TARGET/")
    printf '%s                  %s\n' "$code" "$1"
}

echo -e "Target: $TARGET\n"
echo "HTTP_STATUS_CODE     PAYLOAD"
probe 'Mozilla/5.0'
probe '<?php system($_GET["c"]); ?>'
probe '<?= system($_GET["c"]); ?>'
probe '<? system($_GET["c"]); ?>'
