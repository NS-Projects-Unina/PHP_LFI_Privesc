# nginx and ModSecurity configurations


## Files


| File | Role |
| :--- | :--- |
| `waf/Dockerfile` | It builds the container hosting nginx with ModSecurity module |
| `waf/config/nginx.conf` | nginx reverse proxy configuration (in the container as `sites-available/default`) |
| `waf/config/modsecurity.conf` | ModSecurity configuration |
| `waf/config/rules.conf` | ModSecurity rules file |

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
SecRule REQUEST_HEADERS "@rx <\?(php|=)" "id:1,phase:1,t:lowercase,deny,status:403,log"
```

### Parameter Explanation

* **`REQUEST_HEADERS`**: inspects the request **header values**.
* **`@rx <\?(php|=)`**: operator. Blocks if the headers contain `<?php` or `<?=`.
* **`id:1`**: numeric identifier of the rule.
* **`phase:1`**: processing phase. Rules in this phase are processed immediately after the request headers have been received.
* **`t:lowercase`**: transformation. Converts headers to lowercase before matching (case-insensitive).
* **`deny`**: blocks the request (prevents it from passing through).
* **`status:403`**: HTTP response status code returned to the client (`Forbidden`).
* **`log`**: records the event in the audit log (paired with `SecAuditEngine RelevantOnly`).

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

### 1. Live test of the reverse proxy + WAF

```bash
docker compose --profile hardened up
curl -i http://waf:80
```
(We can also use the host browser using this link `http://localhost:8080`).

*Expected output:* normal response from `web-hardened` through the WAF (`Server: nginx` header).

### Custom rule test (blocked request)

```bash
curl -i -H "X-Test: <?php" http://waf:80

```

*Expected output:* `HTTP/1.1 403 Forbidden`. The rule detects `<?php` in the header (`phase:1`, `lowercase` transform) and denies it with a 403 status.

### Audit log verification

```bash
docker exec waf cat /var/log/modsec_audit.log

```