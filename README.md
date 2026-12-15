# Edena Plants

E-commerce website for rare, in vitro propagated plants (Monstera, Alocasia).

| Folder | Content |
| --- | --- |
| `frontend/` | Vue 3 single page application (Vite, Tailwind CSS, daisyUI) |
| `backend/` | REST API (Symfony 7.4 LTS, API Platform, Doctrine, MySQL) |
| `docs/` | Project documentation, diagrams, test plan and audits |

The user interface is in French. Code, database and documentation are in English.

## Requirements

- Node.js 22.18+ or 24.12+
- PHP 8.4+ and Composer 2
- Symfony CLI
- Docker

## Getting started

1. Create the local environment file, then set your own passwords in it:

   ```sh
   cp .env.example .env
   ```

2. Start MySQL (port 3309) and phpMyAdmin (port 8084):

   ```sh
   docker compose up -d
   ```

3. Start the front end on <http://localhost:5173>:

   ```sh
   cd frontend
   npm install
   npm run dev
   ```

## Production

The whole application runs with one command on a server with Docker. The
[deployment guide](docs/deployment/README.md) covers installation, updates, rollback and backups.

## Documentation

| Document | Content |
| --- | --- |
| [Diagrams](docs/diagrams/README.md) | Use cases, site map, sequence, activity, classes, data models |
| [Database](docs/database/README.md) | Tables, design choices and SQL examples |
| [Test plan](docs/tests/README.md) | Strategy, scenarios and commands |
| [Front end audit](docs/audits/frontend.md) | Lighthouse and accessibility results |
| [Back end audit](docs/audits/backend.md) | OWASP API Security Top 10, performance and known limits |

## Workflow

- One GitHub issue and one branch per feature, merged through a pull request.
- Every feature ships with its tests: Cypress for the front end, PHPUnit for the API.
- GitHub Actions must be green before merging.

## API

```sh
cd backend
composer install
```

Create `backend/.env.local` with your own `APP_SECRET`, `JWT_PASSPHRASE` and `DATABASE_URL`
(same password as `MYSQL_PASSWORD` in the root `.env`), and `backend/.env.test.local` with the
last two. Then:

```sh
php bin/console lexik:jwt:generate-keypair
symfony serve --no-tls --port=8001
```

The interactive documentation is available on <http://localhost:8001/api>.

| Command | Purpose |
| --- | --- |
| `composer test` | PHPUnit test suite |
| `composer stan` | PHPStan static analysis (level 8) |
| `composer lint` | Coding standard check |
