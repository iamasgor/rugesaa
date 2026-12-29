<p align="center">
  <img src="public/images/rugesaa-logo.png" alt="RUGESAA logo" width="120">
</p>

<h1 align="center">RUGESAA</h1>

<p align="center">
  The website and members portal of the<br>
  <strong>Rajshahi University Geography &amp; Environmental Studies Alumni Association</strong>
</p>

<p align="center">
  <a href="https://github.com/iamasgor/rugesaa/actions/workflows/tests.yml"><img src="https://github.com/iamasgor/rugesaa/actions/workflows/tests.yml/badge.svg?branch=main" alt="Test status"></a>
</p>

RUGESAA connects graduates of the Department of Geography & Environmental Studies, University of Rajshahi. Alumni use this site to join the association, pay their fees, register for reunions and find each other. The committee runs it all from an admin panel.

## Features

**For visitors**

- Register as a member and pay online
- Read news, browse events and look through photo albums
- Find batch representatives
- Donate, or place an advertisement, by online payment or bank transfer
- See an overview of the association's funds

**For members**

- Log in with a member ID, such as `LM-0001-2012`, sent by SMS once the membership is active
- Search the alumni directory
- Register and pay for events
- Update their profile and renew their membership

**For the committee**

- Manage members, membership plans, events, news, albums and page content
- Review donations and advertisements paid by bank transfer
- Follow payments and SMS delivery, and export members and transactions to CSV or Excel

## Built with

- [Laravel 13](https://laravel.com) and PHP 8.5
- [Livewire 4](https://livewire.laravel.com) and [Tailwind CSS 4](https://tailwindcss.com)
- [Filament 5](https://filamentphp.com) for the admin panel
- [Pest](https://pestphp.com), [Larastan](https://github.com/larastan/larastan) and [Pint](https://laravel.com/docs/pint) for tests and code quality
- [PayStation](https://paystation.com.bd) for payments and ApiNet for SMS

## Run it locally

You need PHP 8.5, Composer 2, and Node.js 22 with npm. The database is SQLite, so there is no database server to set up.

```bash
git clone https://github.com/iamasgor/rugesaa.git
cd rugesaa

composer setup                                      # dependencies, .env, database and assets
php artisan storage:link                            # makes uploaded photos visible
php artisan db:seed --class=MembershipPlanSeeder    # adds the membership plans
php artisan app:create-admin you@example.com        # prints the admin password once

composer dev                                        # starts the site
```

Open <http://localhost:8000>, or <http://localhost:8000/admin> for the admin panel.

You can explore the site without any payment or SMS account:

- **Emails** are written in full to `storage/logs/laravel.log` instead of being sent.
- **SMS** are not sent; the log only notes that one was skipped. Register with an email address to see a new member's ID and password in the logged email.
- **Payments** need PayStation sandbox credentials. Set `PAYSTATION_MERCHANT_ID` and `PAYSTATION_PASSWORD` in `.env`, and keep `PAYSTATION_SANDBOX=true`.

## Tests and code style

```bash
composer test    # code style, static analysis and the full test suite
composer lint    # fix code style
```

If PHPStan runs out of memory, run it on its own with `vendor/bin/phpstan analyse --memory-limit=1G`.

## Deployment

[DEPLOYMENT.md](DEPLOYMENT.md) covers server setup, configuration, scheduled tasks, updates and backups.

## Contributing

Bug reports and suggestions are welcome in [Issues](https://github.com/iamasgor/rugesaa/issues). For a code change, open a pull request against `main` and make sure `composer test` passes.

Please don't report security problems, or post members' personal details, in a public issue. Use the contact form on the association's website instead.

## Credits

Designed and developed by [Ali Asgor](https://github.com/iamasgor), MS 2012, an alumnus of the department.

© Rajshahi University Geography & Environmental Studies Alumni Association. All rights reserved.
