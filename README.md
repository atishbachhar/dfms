# CodeIgniter 4 Framework

## What is CodeIgniter?

CodeIgniter is a PHP full-stack web framework that is light, fast, flexible and secure.
More information can be found at the [official site](https://codeigniter.com).

This repository holds the distributable version of the framework.
It has been built from the
[development repository](https://github.com/codeigniter4/CodeIgniter4).

More information about the plans for version 4 can be found in [CodeIgniter 4](https://forum.codeigniter.com/forumdisplay.php?fid=28) on the forums.

You can read the [user guide](https://codeigniter.com/user_guide/)
corresponding to the latest version of the framework.

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Contributing

We welcome contributions from the community.

Please read the [*Contributing to CodeIgniter*](https://github.com/codeigniter4/CodeIgniter4/blob/develop/CONTRIBUTING.md) section in the development repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library

## DFMS license activation

The application checks its license before serving the dashboard, browser modules, and API routes. Login, registration, language switching, and the activation screen remain available without an active license.

1. Configure `LICENSE_SERVER_URL`, the registered `LICENSE_PRODUCT_CODE` (defaults to `DFMS`), and the product-specific `LICENSE_API_KEY` in the deployment `.env`.
2. Set `LICENSE_TOKEN_SECRET` to a private random value, or set `encryption.key`, to encrypt locally stored license credentials. Generate a value with `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`. Keep it stable and do not commit it.
3. Run `php spark migrate` to create the license tables.
4. Open `/activate` and enter the product license key.

The local license API signs HS256 tokens with the product API key; `LICENSE_TOKEN_SECRET` is for local credential encryption and is not a substitute for `LICENSE_API_KEY`. See [LICENSE_ACTIVATION.md](LICENSE_ACTIVATION.md) for deployment details.

## DFMS application

This repository is the Dairy Farm Management System built on CodeIgniter 4. It
provides multi-farm livestock, milk, health, breeding, feed, inventory,
purchasing, sales, finance, payroll, reporting and IoT modules with a versioned
`/api/v1` REST API.

- [User and administrator guide](docs/USER_GUIDE.md) (also as a printable [HTML guide](public/user-guide.html))
- [Operations, backup and restore runbook](docs/OPERATIONS.md)

### Local setup

```bash
composer install
cp env .env            # then set app.baseURL, database.* and app.apiSecret
                       # (the web installer writes .env and generates apiSecret)
php spark migrate
php spark db:seed InitialSetupSeeder
php spark db:seed DemoDataSeeder   # optional: realistic demo farm, herd and history
php spark serve
```

The seeder creates a demo farm and an administrator account; change the
password immediately outside local development. `DemoDataSeeder` adds a second
farm, a larger herd, milk history and one login per role (all demo users share
`Demo@12345`); it is idempotent and should only be used for demos.

### Recurring reminders

Run `php spark dfms:reminders` from cron to generate low-stock, expiry,
overdue-invoice, vaccination and IoT-offline notifications. See the operations
runbook for the suggested schedule and options.

