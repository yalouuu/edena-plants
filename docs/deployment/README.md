# Deployment

The production version runs on one Linux server with Docker Compose.

```mermaid
flowchart LR
    visitor([Browser]) -- HTTPS --> web
    subgraph server [Server]
        web["web<br>Caddy + built Vue application"] -- FastCGI --> api["api<br>PHP-FPM + Symfony"]
        api --> database[("database<br>MySQL 8.4")]
        web -. read only .-> uploads[/uploaded photos/]
        api --> uploads
    end
```

Only Caddy is reachable from the Internet. It serves the website and the photos, forwards `/api` to
PHP, and obtains and renews the HTTPS certificate by itself.

## First installation

Requirements: a server with 2 GB of memory or more (Ubuntu LTS or Debian), a domain name, and
Docker Engine with the Compose plugin.

1. **Point the domain name to the server** with an `A` record (and `AAAA` for IPv6). The certificate
   cannot be created before.
2. **Secure the server.** Log in with an SSH key, then disable password logins
   (`PasswordAuthentication no`), open only the ports 22, 80 and 443, and turn on the automatic
   security updates (`unattended-upgrades`).
3. **Get the code and create the secrets.**

   ```sh
   git clone https://github.com/yalouuu/edena-plants.git && cd edena-plants
   cp .env.prod.example .env.prod && chmod 600 .env.prod
   openssl rand -hex 32   # once for each secret of .env.prod
   ```

4. **Start the website.** The database tables and the session keys are created on the first start.

   ```sh
   docker compose -f compose.prod.yaml --env-file .env.prod up -d --build --wait
   ```

5. **Create the administrator.** The password is asked without being displayed.

   ```sh
   docker compose -f compose.prod.yaml --env-file .env.prod exec api \
       php bin/console app:create-admin you@example.com Firstname Lastname
   ```

6. **Check the result**, then add the plants from the back office.

   ```sh
   scripts/smoke-test.sh https://your-domain.example
   ```

To try the production version on a computer, use `SITE_ADDRESS=http://localhost` in `.env.prod`.
Add `HTTP_PORT=8090` and `HTTPS_PORT=8493` if the usual ports are taken.

## Settings

| Variable of `.env.prod` | Purpose |
| --- | --- |
| `SITE_ADDRESS` | Domain name. Caddy enables HTTPS for it |
| `APP_SECRET` | Signs the internal data of Symfony |
| `JWT_PASSPHRASE` | Protects the private key that signs the sessions |
| `MYSQL_PASSWORD` | Database password, letters and digits only |

The secrets only exist in this file, never in Git nor in the Docker images. Differences with the
development version: cookies only sent over HTTPS, no error details, no interactive API
documentation, no sample data, PHP without administrator rights.

## Update

```sh
scripts/backup.sh
git fetch --tags && git checkout v1.1.0
docker compose -f compose.prod.yaml --env-file .env.prod up -d --build --wait
scripts/smoke-test.sh https://your-domain.example
```

The new images are built while the previous version is still running. The website is then
unavailable for a few seconds while the containers are replaced.

## Rollback

Check out the previous tag and run the same `up` command. If the failed version contained a
database migration, also restore the backup made just before the update.

## Backups

`scripts/backup.sh` saves the database and the photos in `backups/` and keeps 14 days. Run it every
night with `crontab -e`:

```text
0 3 * * * /home/deploy/edena-plants/scripts/backup.sh >> /home/deploy/backup.log 2>&1
```

A backup on the same server does not survive its loss: copy the folder to another place every day,
and encrypt it because it contains personal data.

```sh
scripts/restore.sh backups/database-<date>.sql.gz backups/uploads-<date>.tar.gz
```

Try a restoration regularly. A backup that was never restored is not a backup.

## Monitoring

| Need | How |
| --- | --- |
| Is the website up? | An external service that calls `/api/plants` every 5 minutes: it checks Caddy, PHP and MySQL |
| What went wrong? | `docker compose -f compose.prod.yaml --env-file .env.prod logs api` (50 MB at most for each container) |
| Is a service down? | `docker compose -f compose.prod.yaml --env-file .env.prod ps` shows the state of each service |
| Is a dependency vulnerable? | `composer audit` and `npm audit` in the CI |

## Continuous integration

For each pull request, GitHub Actions builds the production images, starts them and runs
`scripts/smoke-test.sh`. A version that does not start is therefore found before the merge.
