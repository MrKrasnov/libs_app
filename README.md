# Web Library

A simple library web app built on [Yii2](https://www.yiiframework.com/). Browse books, search by title/author/genre, and add or update books, authors, and categories.

## Requirements

- [Docker](https://docs.docker.com/get-docker/) and Docker Compose
- PHP >= 8.1 and Composer (only if you run without Docker)

## Quick start (Docker)

```bash
docker compose up -d
```

If `vendor/` is missing:

```bash
docker compose run --rm php composer install
```

Open: [http://127.0.0.1:8000](http://127.0.0.1:8000)

MySQL is started automatically. Schema and seed data are imported from `other_files/library.sql` on the first run.

| Service | Host access              | Credentials        |
|---------|--------------------------|--------------------|
| App     | http://127.0.0.1:8000    | —                  |
| MySQL   | localhost:3306           | `library` / `library` (root: `root`) |

Reset the database volume and re-import the dump:

```bash
docker compose down -v
docker compose up -d
```

## Configuration

Database settings are read from environment variables in `config/db.php`:

| Variable       | Default     | Docker value |
|----------------|-------------|--------------|
| `DB_HOST`      | `localhost` | `mysql`      |
| `DB_NAME`      | `library`   | `library`    |
| `DB_USER`      | `root`      | `library`    |
| `DB_PASSWORD`  | _(empty)_   | `library`    |

These are set in `docker-compose.yml` for the `php` service.

## Directory structure

```
assets/           Asset bundles
components/       App services and helpers
  helpers/
  services/
config/           Application configuration
controllers/      Web controllers
dto/              Data transfer objects
models/           Application models
other_files/      SQL dump (library.sql)
runtime/          Runtime files (logs, cache)
tests/            Codeception tests
views/            View templates
web/              Web root (index.php, CSS, JS, images)
widgets/          Widgets
docker-compose.yml
yii               Console entry point
```

## Main routes

| Action                         | Description                |
|--------------------------------|----------------------------|
| `/` (`site/index`)             | Book list / search         |
| `/book/page?id=`               | Book details               |
| `/form/view-add-form`          | Add book / author / genre  |
| `/form/view-update-form?id=`   | Update book                |

## Console

```bash
docker compose exec php php yii help
```

## Tests

```bash
vendor/bin/codecept run
```

Test app config: `config/test.php`.

## License

See [LICENSE.md](LICENSE.md).
