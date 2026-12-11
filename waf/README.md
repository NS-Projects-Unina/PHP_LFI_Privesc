# nginx and ModSecurity configurations


## Files


| File | Role |
| :--- | :--- |
| `waf/Dockerfile` | It builds the container hosting nginx with ModSecurity module |
| `waf/config/nginx.conf` | nginx reverse proxy configuration (in the container as `sites-available/default`) |
| `waf/config/modsecurity.conf` | ModSecurity configuration |
| `waf/config/rules.conf` | ModSecurity rules file |
| `waf/scripts/refresh_waf.sh` | Pushes the edited `rules.conf` into the running container and reloads nginx (runtime-only; rebuild to persist) |
| `waf/scripts/test_waf.sh` | Probes the live WAF with benign and PHP-tag payloads (User-Agent header) |

---

## Nginx configuration (`config/nginx.conf`)

```nginx
server{
    listen 80;
    modsecurity on;
    modsecurity_rules_file /etc/nginx/modsec/modsecurity.conf;
    
    location / {
        proxy_pass http://web-hardened:80;
        proxy_set_header Host $http_host;
        proxy_set_header X-Real-IP $remote_addr;
    }
}
```

- This file defines a `server` block (virtual host), not the main `/etc/nginx/nginx.conf` containing the global `http { ... }` context. On Debian/Ubuntu-based Nginx images, `nginx.conf` loads active sites via `include /etc/nginx/sites-enabled/*;`, where `sites-enabled/` contains symbolic links pointing to configuration files stored in `sites-available/`. Because the symlink `/etc/nginx/sites-enabled/default -> /etc/nginx/sites-available/default` already exists out of the box, overwriting `sites-available/default` in the `Dockerfile` activates the reverse proxy immediately without having to remove the default site or manually link a new file (`ln -s`).

### Directives

* **`listen 80;`**: the container listen on the internal port `80` (the public port is defined through the port mapping in the compose file).
* **`modsecurity on;` + `modsecurity_rules_file /etc/nginx/modsec/modsecurity.conf;`**: activate the WAF engine and load its configuration from the path where the Dockerfile copied it (`/etc/nginx/modsec/`).
* **`location / { proxy_pass http://web-hardened:80; }`**: forward all the request to the internal backend (`web-hardened` resolved by Docker internal DNS).
* **`proxy_set_header Host $http_host;`**: preserves the hostname and port. It is essential for redirects (the backend constructs the `Location` header by reading the received `Host` header) and for the `127.0.0.1:8080:80` port mapping: Docker translates ports only at the **network layer (TCP)**, leaving the **application payload (HTTP)** intact, where the browser wrote `Host: localhost:8080`. The `$host` variable strips the port (passing only `localhost`), causing redirects to the standard port `80`; `$http_host`, on the other hand, works in both cases.
* **`proxy_set_header X-Real-IP $remote_addr;`**: since the connection to the backend is initiated by the WAF, the backend would otherwise always see the proxy's IP in its logs; this directive instead forwards the real IP address of the originating client.
* **Optional directives not present in the actual file**: `server_tokens off` (hides the exact Nginx version) and `proxy_hide_header X-Powered-By` (removes the header that reveals the backend's language/framework).

---

## ModSecurity Configuration (`config/modsecurity.conf`)

```apache
SecRuleEngine On
SecRequestBodyAccess On
SecAuditEngine RelevantOnly
SecAuditLog /var/log/modsec_audit.log
Include /etc/nginx/modsec/rules.conf

```

### Directives

* **`SecRuleEngine On`**: active blocking mode, requests that violate rules are blocked. (Alternative: `DetectionOnly`, which logs anomalies without blocking traffic.)
* **`SecRequestBodyAccess On`**: enables inspection of the HTTP request **body** (e.g., POST forms, JSON), not just the URL/query string. Essential for analyzing data sent in the body.
* **`SecAuditEngine RelevantOnly`**: writes to the audit log only the requests that triggered a rule (anomalies/blocked requests), avoiding logging every normal request.
* **`SecAuditLog /var/log/modsec_audit.log`**: path to the audit log inside the container.
* **`Include /etc/nginx/modsec/rules.conf`**: separates the engine configuration from the actual security rules (written in `rules.conf`).

---

## Rules (`config/rules.conf`)

```apache
SecRule REQUEST_HEADERS "@rx <\?" "id:1,phase:1,t:lowercase,deny,status:403,log"
```

### Parameter Explanation

* **`REQUEST_HEADERS`**: inspects the request **header values**.
* **`@rx <\?`**: operator. Blocks any header that contains the literal `<?` (escaped `\?`): `<?php`, `<?=`, or bare `<?`.
* **`id:1`**: numeric identifier of the rule.
* **`phase:1`**: processing phase. Rules in this phase are processed immediately after the request headers have been received.
* **`t:lowercase`**: transformation. Converts headers to lowercase before matching (case-insensitive).
* **`deny`**: blocks the request (prevents it from passing through).
* **`status:403`**: HTTP response status code returned to the client (`Forbidden`).
* **`log`**: records the event in the audit log (paired with `SecAuditEngine RelevantOnly`).

### Rule evolution

The rule defends the header sink behind **log poisoning -> LFI -> RCE**: an attacker puts PHP into a request header (e.g. `User-Agent`), the proxy/backend writes it to a log, and a Local File Inclusion then includes that log so PHP interprets the injected code. The rule blocks delivery by rejecting any header carrying a PHP opening tag. It was tightened in three steps, each closing the previous bypass:

1. **`@contains <?php`** - blocks the obvious payload `<?php ... ?>`.
   *Bypass:* PHP also runs the **short echo tag** `<?= ... ?>` (always on since PHP 5.4). `<?= system($_GET['c']); ?>` contains no `<?php`, so the rule misses it.

2. **`@rx <\?(php|=)`** - regex matching `<?php` or `<?=`; closes the short-echo bypass.
   *Bypass:* the bare **short open tag** `<?` (with `short_open_tag=On`). `<? system($_GET['c']); ?>` has neither `php` nor `=` after `<?`, so the regex misses it.

3. **`@rx <\?`** - the fully hardened form, shown in the code block above. It targets the **invariant**: every PHP opening form (`<?php`, `<?=`, `<?`) begins with `<?`, so matching that literal substring blocks all three. Keeping `@rx` across every stage is a style choice for uniformity; `@rx <\?` is functionally equivalent to `@contains <?`.

**Scope and limits.** The rule inspects `REQUEST_HEADERS` (covering `User-Agent`, `Referer`, ...) and `t:lowercase` neutralises case tricks such as `<?PHP`. It does **not** inspect the request line/URI or body - out of scope for this header sink.

**Defense in depth.** This is a blacklist on a necessary invariant (`<?`): robust for the header sink, but a WAF rule is a mitigation, not the cure. The real fix is in the application - keep user input out of `include()`/`require()` (the LFI), do not log attacker-controlled data into an includable/interpretable file, and set `short_open_tag=Off` / `allow_url_include=Off`. The WAF raises the bar and buys time; it does not remove the vulnerability.

---

## Dockerfile (`waf/Dockerfile`)

```dockerfile
FROM debian:bookworm-slim
RUN apt update && apt install -y --no-install-recommends nginx \
    libnginx-mod-http-modsecurity && rm -rf /var/lib/apt/lists/*
COPY ./config/modsecurity.conf ./config/rules.conf /etc/nginx/modsec/
COPY ./config/nginx.conf /etc/nginx/sites-available/default
EXPOSE 80
CMD ["nginx","-g","daemon off;"]

```

### Line-by-Line Explanation

* **`FROM debian:bookworm-slim`**: minimal Debian base image.
* **`apt install nginx libnginx-mod-http-modsecurity`**: installs Nginx and the ModSecurity module for the Nginx HTTP daemon (the package name corresponds to the module loaded by `modsecurity on;`).
* **`COPY ./config/modsecurity.conf ./config/rules.conf /etc/nginx/modsec/`**: copies the engine configuration and rules into the path referenced by `nginx.conf` and `modsecurity.conf` (`/etc/nginx/modsec/`).
* **`COPY ./config/nginx.conf /etc/nginx/sites-available/default`**: overwrites the default site directly.
* **`EXPOSE 80`**: documents the internal container port (the actual host-exposed port is defined by the port mapping in Docker Compose).
* **`CMD ["nginx","-g","daemon off;"]`**: forces Nginx to run in the *foreground*; if it started in the background as a daemon, Docker would consider the main process exited and immediately stop the container.

---

## Verification and Testing

> **`rules.conf` is baked into the image** (see the Dockerfile: it is `COPY`-ed, not bind-mounted). `scripts/refresh_waf.sh` pushes an edited `config/rules.conf` into the running container and hot-reloads nginx - a fast, **runtime-only** update, wiped on any container recreate/rebuild. For a **persistent** change, rebuild the image: `docker compose --profile hardened up -d --build waf`. A plain `up` reuses the cached image, so it neither picks up a host edit nor restores a runtime override.

### 1. Bring up the stack

```bash
docker compose --profile hardened up -d
```

The WAF is published on the host at `http://localhost:8080`. The internal name `waf` resolves only between containers on the Docker networks, not from the host shell, so host-side tests use `localhost:8080`.

### 2. Apply an edited rule

```bash
# after editing config/rules.conf
./waf/scripts/refresh_waf.sh
```

Pushes the edited `config/rules.conf` into the running `waf` container, validates it with `nginx -t`, and hot-reloads nginx. Runtime-only - rebuild the image to persist the change.

### 3. Probe the WAF

```bash
./waf/scripts/test_waf.sh
```

Sends a benign request plus three PHP-tag payloads in the **User-Agent** header and prints the HTTP status of each. The benign request stays non-403; the PHP-tag payloads return `403` according to the active rule (see *Rules* above).

Single manual check:

```bash
curl -i -A '<?php system($_GET["c"]); ?>' http://localhost:8080
```

*Expected:* `HTTP/1.1 403 Forbidden` - the rule detects the PHP opening tag in the header (`phase:1`, `t:lowercase`) and denies it.

### 4. Audit log

```bash
docker exec waf cat /var/log/modsec_audit.log
```
