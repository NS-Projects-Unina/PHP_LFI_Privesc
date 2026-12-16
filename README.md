# unina-php-lfi-privesc-lab

Security lab for the M.Sc. Network Security course at Università degli Studi di
Napoli Federico II. A PHP web app is attacked through the usual chain - LFI, log
poisoning, RCE, then a privilege escalation that hands you root - and the same
codebase, run in hardened mode behind a ModSecurity WAF, closes each demonstrated
step.

**Warning:** the app is vulnerable on purpose. Keep it bound to `127.0.0.1` and
don't put it on a network you don't fully control.

One image, two modes, selected by the Compose profile:

| Mode | Profile | Entry point | LFI | Log poisoning | Cron privesc |
|------|---------|-------------|-----|---------------|--------------|
| Vulnerable | `vulnerable` | app on `127.0.0.1:8080` | open | possible | possible |
| Hardened | `hardened` | WAF on `127.0.0.1:8080` → app | blocked | blocked | blocked |

## The web application

An employee training portal. An admin assigns text-only courses to employees;
each employee reads the lessons and marks the course complete; a completion
certificate is then shown.

- `index.php` - public landing, lists the courses. No session, no dynamic include.
- `login.php` - bcrypt login (`password_verify`), prepared statement,
  `session_regenerate_id` on success.
- `app.php` - the authenticated router. This is where the LFI is, in vulnerable
  mode.
- `logout.php` - clears the session data, expires the session cookie, destroys
  the session.
- `complete.php` - POST-only handler that marks a course complete; it checks the
  CSRF token and that every lesson was viewed, server-side.
- Employees see **My courses**, **Certificates** and **Profile**. They open a
  course and read its lessons; **Complete course** unlocks only once every lesson
  has been opened, and writes the completion to the `enrollments` table. The
  certificate is rendered on the fly from completed enrollments - there is no
  certificates table.
- Admins see **Profile** and **Manage** only. From Manage they assign or remove
  courses and open any employee's profile. They don't take courses themselves, and
  the router bounces them out of the employee pages server-side. An employee who
  asks for **Manage** is refused with an access-denied message.

Defenses that stay on in both modes: every query that takes user input uses a
prepared PDO statement, CSRF tokens on the course-completion and admin assignment
forms, the course, certificate and profile pages scope their data to the signed-in
user so an employee can't reach another user's records by tampering with the request
(only an admin can open another user's profile), login failures return one generic
error, and user-supplied strings are escaped with `htmlspecialchars` before output.

Seed accounts:

| Username | Password | Role |
|----------|----------|------|
| `admin` | `Adm!n_7xQ2pR` | administrator |
| `mario` | `M4rio.Rossi#19` | employee |
| `pentest` | `pentest123` | employee - the weak known account the attack starts from |

## Architecture

Three Docker networks. The database sits on an internal network with no port
published to the host.

Networks:

- `ext_net` 10.0.1.0/24 - the network published to the host.
- `app_net` 10.0.2.0/24 - internal, between the WAF and the hardened app.
- `db_net` 10.0.3.0/24 - internal, between the apps and the database.

Vulnerable profile:

- `web-vuln` on `ext_net` and `db_net`
- `db` on `db_net`
- `pentest` on `ext_net`
- `sniffer-vuln` shares `web-vuln`'s network namespace

Hardened profile:

- `waf` on `ext_net` and `app_net`
- `web-hardened` on `app_net` and `db_net`
- `db` on `db_net`
- `pentest` on `ext_net`
- `sniffer-hard` shares `waf`'s network namespace

Services:

- `db` - MySQL 8, seeded from `db/init.sql`. The data directory is bind-mounted to
  `./db/db_data` on the host, so it survives `down`/`up`. Tables: `users`,
  `courses`, `lessons`, `enrollments`, `lesson_views`.
- `web-vuln` / `web-hardened` - the same PHP 8.5 + Apache image from `web/`, with
  `HARDENED=0` or `HARDENED=1`.
- `waf` - nginx + ModSecurity in front of the hardened app (hardened profile only).
- `pentest` - Alpine box on `ext_net` (`10.0.1.50`), the attacker's foothold, with
  `pentest/scripts/` and `pentest/payloads/` mounted read-only and `pentest/c2/`
  read-write. Full walkthrough in [pentest/README.md](pentest/README.md).
- `sniffer-vuln` / `sniffer-hard` - Alpine + `tcpdump`. They share the network
  namespace of `web-vuln` (or `waf`), so they can see its traffic. Nothing runs
  automatically: exec in (the box has `sh`, not `bash`) and start
  `tcpdump -i any -w /captures/dump.pcap` yourself - the container has two
  interfaces, so `-i any` matters. The files land in `sniffer/captures-vuln/` or
  `sniffer/captures-hard/`. Over plain HTTP the session cookie is visible in the
  capture.

## Running

Needs Docker with the Compose plugin. Every service belongs to a profile, so a
profile has to be enabled (the examples below pass `--profile`). Run one profile at
a time: both bind `127.0.0.1:8080`, so bring one down before bringing the other up.

Vulnerable:

```bash
docker compose --profile vulnerable up -d --build
```

Hardened:

```bash
docker compose --profile hardened up -d --build
```

Either way the portal is at **http://127.0.0.1:8080**. Shell into the attacker box:

```bash
docker compose --profile vulnerable exec pentest bash   # or --profile hardened
```

Stop the profile you brought up (the DB data is kept):

```bash
docker compose --profile vulnerable down   # or --profile hardened
```

Reset the DB to the seed: the bind mount isn't removed by `down -v`, so delete the
data directory by hand and bring it back up - `init.sql` runs again on an empty dir:

```bash
docker compose --profile vulnerable down   # the profile currently up
sudo rm -rf ./db/db_data
docker compose --profile vulnerable up -d --build
```

## The attack chain (vulnerable mode)

Starting from the weak employee account, the authenticated router is abused for
Local File Inclusion. That is turned into remote code execution through log
poisoning, and a maintenance task that runs as root lets the web-user shell become
a root shell: LFI, log poisoning, RCE, then privilege escalation.

The exact requests, payloads and the scripts that automate the chain are in
[pentest/README.md](pentest/README.md).

## What hardening changes (remediation)

Hardened mode (`HARDENED=1`, Compose `hardened` profile) shuts each of those steps and adds a WAF in front:

- **Router.** `app.php` stops including the raw `?page=` and resolves the request
  against a whitelist of application pages (plus the lesson files), so the LFI is
  gone.
- **Permissions.** The maintenance script (already owned by root) is no longer
  world-writable, so the web user can't overwrite the task that cron runs. The
  privilege escalation is closed.
- **Session cookies.** Session hardening sets `HttpOnly` and `SameSite=Lax`, so the
  cookie can't be read from JavaScript and isn't sent on cross-site subrequests.
  (No `Secure`: the lab is HTTP.)
- **WAF.** An nginx + ModSecurity reverse proxy sits in front of the app, which is
  no longer exposed directly on the external network. It filters out the
  log-poisoning request before it reaches Apache. How the proxy and its rules are
  built, configured and tested is in
  [waf/README.md](waf/README.md).

## Layout

```
db/init.sql          schema + seed (users, courses, lessons, enrollments, lesson_views)
web/Dockerfile       PHP 8.5 + Apache image (real access.log, cron)
web/config/php.ini   deliberately permissive PHP settings
web/cron/            backup.sh + lab-cron + entrypoint.sh (perms, session hardening)
web/src/             the application
waf/                 nginx + ModSecurity reverse proxy - see waf/README.md
pentest/             attacker box + scripts, payloads and TLS c2 - see pentest/README.md
sniffer/             tcpdump box; captures go to captures-vuln/ and captures-hard/
docker-compose.yml   vulnerable / hardened profiles, three networks, db bind mount
```
