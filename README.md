# unina-php-lfi-privesc-lab

Dockerized security lab that demonstrates a full attack chain against a PHP web
application — **Local File Inclusion → log poisoning → remote code execution →
privilege escalation to root** — and the hardening that closes it, including a
ModSecurity WAF. Built for the M.Sc. Network Security course, Università degli
Studi di Napoli Federico II.

> ⚠️ **Intentionally vulnerable. Run it only on your own machine, bound to
> `127.0.0.1`. Never expose it to a network.**

The same image runs in two modes, chosen by the `HARDENED` environment variable
and by the Compose profile:

| Mode | Profile | Entry point | LFI | Log poisoning | Cron privesc |
|------|---------|-------------|-----|---------------|--------------|
| Vulnerable | `vulnerable` | web app on `127.0.0.1:8080` | open | possible | possible |
| Hardened | `hardened` | WAF on `127.0.0.1:8080` → web app | blocked | blocked | blocked |

---

## The web application

A small **employee training portal**: an administrator assigns text-only courses
to employees, each employee reads the lessons and marks the course as complete,
and the portal issues a certificate. It is a realistic app, not a toy page, so
the vulnerability lives in plausible code rather than in an obvious sink.

- **Public landing** (`index.php`) — lists the courses on offer, no session, no
  dynamic include.
- **Sign-in** (`login.php`) — prepared statement + `password_verify` against a
  bcrypt hash, `session_regenerate_id` on success.
- **Restricted area** (`app.php`) — the router. **This is where the LFI lives**
  in vulnerable mode.
- **Employees** see *My courses* and *Certificates*. They open a course, read its
  lessons, and the *Complete course* button unlocks only after every lesson has
  been read; completion and the certificate are then stored in the database.
- **Administrators** see only *Profile* and *Manage*. From *Manage* they assign
  or remove courses and open any employee's profile. They never take courses.

Accounts created by the database seed:

| Username | Password | Role |
|----------|----------|------|
| `admin` | `Adm!n_7xQ2pR` | administrator |
| `mario` | `M4rio.Rossi#19` | employee |
| `pentest` | `pentest123` | employee (the weak, known account used to start the attack) |

Application-level defenses that stay on in both modes: prepared statements
everywhere (no SQL injection), per-session CSRF tokens on every state-changing
form, `user_id` always taken from the session (no IDOR / user enumeration),
output escaped with `htmlspecialchars`.

---

## Architecture

Three isolated Docker networks; the database is never reachable from outside.

```
                 ext_net (10.0.1.0/24)        app_net (10.0.2.0/24, internal)      db_net (10.0.3.0/24, internal)
                 ────────────────────         ──────────────────────────────      ──────────────────────────────
 vulnerable:     web-vuln ───────────────────────────────────────────────────────── db
                 pentest

 hardened:       waf ──────────────────────── web-hardened ───────────────────────── db
                 pentest
```

- **`db`** — MySQL 8, seeded from `db/init.sql`. Data lives in the named volume
  `db_data`, so it survives `docker compose down`/`up`.
- **`web-vuln` / `web-hardened`** — the same PHP 8.5 + Apache image, built from
  `web/`, with `HARDENED=0` or `HARDENED=1`.
- **`waf`** — nginx + ModSecurity in front of the hardened app (hardened profile
  only).
- **`pentest`** — Alpine box with `curl`/`netcat` on `ext_net`, the attacker's
  foothold.

---

## Running

Requires Docker with the Compose plugin.

Vulnerable mode:

```bash
docker compose --profile vulnerable up -d --build
```

Hardened mode:

```bash
docker compose --profile hardened up -d --build
```

Either way the portal is at **http://127.0.0.1:8080**. Open a shell in the
attacker box with:

```bash
docker compose exec pentest bash
```

Stop everything (data is kept):

```bash
docker compose --profile vulnerable down
```

Reset the database to the seed (wipes completions and assignments):

```bash
docker compose --profile vulnerable down -v
```

---

## The attack chain (vulnerable mode)

1. **Sign in** as the known weak account `pentest` / `pentest123`.
2. **Local File Inclusion.** The router passes `?page=` straight into
   `include()`, so an authenticated request such as
   `app.php?page=/etc/passwd` reads files outside the webroot (there is no
   `open_basedir`, on purpose — see `web/config/php.ini`).
3. **Log poisoning.** `allow_url_include` is off, so remote inclusion is out.
   Instead, send a request whose `User-Agent` contains PHP code; Apache writes it
   verbatim to `/var/log/apache2/access.log` (a real file in this image, not the
   base image's symlink to stdout).
4. **Remote code execution.** Include the poisoned log through the LFI
   (`app.php?page=/var/log/apache2/access.log`); the injected PHP runs as the web
   user `www-data`.
5. **Privilege escalation to root.** `/opt/maintenance/backup.sh` is
   world-writable (`0777`) and cron runs it **as root every minute**
   (`web/cron/lab-cron`). Overwrite it from the RCE with a root payload, wait one
   minute, and you have root.

## What the hardening changes (`HARDENED=1` + WAF)

- **Router whitelist.** `app.php` stops using the raw `?page=`: it runs
  `basename()`, strips `.php`, and includes only a fixed allow-list of pages plus
  the real lesson files. The LFI is closed.
- **File permissions.** The entrypoint makes `/opt/maintenance/backup.sh`
  `root:root 0755`, so `www-data` can no longer rewrite the cron script.
- **WAF.** nginx + ModSecurity in front of the app rejects any request whose
  headers contain `<?php` (HTTP 403), blocking the log-poisoning payload before
  it reaches Apache.

---

## Layout

```
db/init.sql              schema + seed (users, courses, lessons, enrollments, lesson_views)
web/Dockerfile           PHP 8.5 + Apache image (real access.log, cron)
web/config/php.ini       deliberately permissive PHP settings
web/cron/                backup.sh (root, every minute) + lab-cron + entrypoint
web/src/                 the application
waf/                     nginx + ModSecurity (hardened mode)
pentest/                 attacker container
docker-compose.yml       vulnerable / hardened profiles, three networks, db_data volume
```

---

Università degli Studi di Napoli Federico II — M.Sc. Network Security project.
