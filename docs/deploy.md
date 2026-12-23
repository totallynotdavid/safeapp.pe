# Production deploy

The app is a single PHP application with a MariaDB database. It needs no queue
worker and no cron job. Mail goes out after the response, in the same process.

## Server

- PHP 8.4 with the extensions Laravel requires, plus `pdo_mysql` and `zip`.
- MariaDB.
- HTTPS.
- `upload_max_filesize` and `post_max_size` of at least 20 MB, the largest file
  the customer import accepts.

The document root must be [`public/`](../public/). Every other directory,
including `.env`, stays outside it. If the hosting panel cannot move the
document root, replace the web root with a symlink to `public/`. Do not move
`index.php` up a level.

The web server must be able to write to `storage/` and `bootstrap/cache/`.

## First deploy

1. Put the repository on the server, outside the web root.
2. Build the assets on a development machine with `bun run build` and copy
   `public/build/` to the server. Git does not track it.
3. Install the PHP dependencies:

    ```sh
    composer install --no-dev --optimize-autoloader
    ```

4. Copy `.env.example` to `.env` and set the values below.
5. Generate the application key, once:

    ```sh
    php artisan key:generate
    ```

6. Load the data. To bring over the pre-rewrite database, follow the
   [cutover runbook](cutover.md), which also migrates.
7. Cache the configuration, routes and views:

    ```sh
    php artisan optimize
    ```

## Environment

| Variable            | Value                                   |
| ------------------- | --------------------------------------- |
| `APP_ENV`           | `production`                            |
| `APP_DEBUG`         | `false`                                 |
| `APP_URL`           | The public `https://` address           |
| `LOG_LEVEL`         | `warning`                               |
| `DB_*`              | The production database and its account |
| `MAIL_MAILER`       | `resend`                                |
| `RESEND_API_KEY`    | A key from Resend                       |
| `MAIL_FROM_ADDRESS` | An address on a domain Resend verified  |

With `MAIL_MAILER=log`, the default, no mail is sent. Keep a copy of `APP_KEY`
outside the server.

## Each release

```sh
php artisan down
git pull --ff-only
composer install --no-dev --optimize-autoloader
# Copy the new public/build/ here.
php artisan migrate --force
php artisan optimize
php artisan up
```

Back up the database before a release that has a migration. `optimize` caches
the configuration, so run it again after any change to `.env`.

## Check

Request `/up`. It answers 200 when the application boots. It does not check the
database or mail, so also sign in and open one queue.
