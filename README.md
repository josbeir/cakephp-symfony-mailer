# CakePHP Symfony Mailer Bridge

[![PHPStan Level 10](https://img.shields.io/badge/PHPStan-level%2010-brightgreen)](https://github.com/josbeir/cakephp-symfony-mailer)
[![Build Status](https://github.com/josbeir/cakephp-symfony-mailer/actions/workflows/ci.yml/badge.svg?branch=cake6)](https://github.com/josbeir/cakephp-symfony-mailer/actions?query=branch%3Acake6)
[![codecov](https://codecov.io/github/josbeir/cakephp-symfony-mailer/graph/badge.svg)](https://codecov.io/github/josbeir/cakephp-symfony-mailer)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![PHP Version](https://img.shields.io/badge/php-8.5%2B-blue.svg)](https://www.php.net/releases/8.5/en.php)
[![Packagist Downloads](https://img.shields.io/packagist/dt/josbeir/cakephp-symfony-mailer)](https://packagist.org/packages/josbeir/cakephp-symfony-mailer)

`josbeir/cakephp-symfony-mailer` provides a CakePHP 6 mail transport that hands CakePHP's rendered MIME messages to Symfony Mailer.

The `cake6` branch targets the in-development CakePHP 6 release. Use the `main` branch for CakePHP 5 applications.

CakePHP remains responsible for rendering the message. Symfony Mailer is responsible for delivery, so multipart alternatives, attachments, inline `cid:` images, and CakePHP headers are preserved.

## Why use this bridge?

Keep CakePHP's mailer API, templates, localization, and MIME composition while gaining Symfony Mailer's transport ecosystem:

- Use provider bridges and HTTP API transports for services such as Mailgun, Amazon SES, Postmark, and SendGrid.
- Switch between Mailpit or SMTP locally and an API-backed provider in production through configuration alone.
- Configure Symfony's failover and round-robin transports without changing application mailers.
- Preserve multipart text/HTML messages, attachments, inline `cid:` images, custom headers, and envelope recipients.
- Keep delivery concerns out of application mailers: CakePHP builds the message and Symfony Mailer delivers it.

## Symfony Mailer documentation

This bridge delegates transport selection and delivery to Symfony Mailer. See the [Symfony Mailer documentation](https://symfony.com/doc/current/mailer.html) for DSN syntax, built-in transports, TLS settings, failover, and round-robin delivery.

For provider-backed delivery, see [Using a 3rd-party transport](https://symfony.com/doc/current/mailer.html#using-a-3rd-party-transport). Install the provider bridge for the mailer you choose. API-based transports also require Symfony's `symfony/http-client` package; provider bridges do not necessarily install that optional HTTP client themselves. SMTP, Sendmail, and Native transports do not need it. This plugin remains provider-agnostic and supports any transport accepted by Symfony Mailer.

### Commonly supported mailers

Symfony Mailer provides provider bridges for commonly used services including:

| Mailer | Symfony bridge |
| --- | --- |
| AhaSend | `symfony/aha-send-mailer` |
| Amazon SES | `symfony/amazon-mailer` |
| Azure Communication Services | `symfony/azure-mailer` |
| Brevo | `symfony/brevo-mailer` |
| Mailgun | `symfony/mailgun-mailer` |
| Mailjet | `symfony/mailjet-mailer` |
| MailerSend | `symfony/mailer-send-mailer` |
| Mailtrap | `symfony/mailtrap-mailer` |
| Microsoft Graph | `symfony/microsoft-graph-mailer` |
| Postmark | `symfony/postmark-mailer` |
| Resend | `symfony/resend-mailer` |
| SendGrid | `symfony/sendgrid-mailer` |

Symfony also includes built-in `smtp`, `sendmail`, and `native` transports. The provider list changes over time; consult the [Symfony provider table](https://symfony.com/doc/current/mailer.html#using-a-3rd-party-transport) for the complete, current list and each provider's DSN format. Gmail's transport is intended as a convenience for development and testing, not as a production delivery service.

## Requirements

- PHP 8.5 or newer
- CakePHP 6.x (currently `6.x-dev`)
- Symfony Mailer 7.4 or newer within the 7.x series

## Installation

```sh
composer require josbeir/cakephp-symfony-mailer:dev-cake6
bin/cake plugin load CakeSymfonyMailer
```

Until CakePHP 6 and Chronos 4 have stable releases, the application's root `composer.json` must allow their development versions. For example, set `"minimum-stability": "dev"` and `"prefer-stable": true` before running the installation command. Dependency stability settings in this plugin do not apply to the consuming application.

Install the Symfony provider bridge and any additional component required by the chosen DSN. The Mailgun bridge depends on `symfony/mailer`, but its HTTP API transport does not pull in `symfony/http-client` automatically. For Mailgun API delivery, install both explicitly:

```sh
composer require symfony/mailgun-mailer symfony/http-client
```

## Configuration

Configure the transport through CakePHP's normal `EmailTransport` settings:

```php
use CakeSymfonyMailer\Mailer\Transport\SymfonyMailerTransport;

'EmailTransport' => [
    'default' => [
        'className' => SymfonyMailerTransport::class,
        'dsn' => env('MAILER_DSN'),
    ],
],
```

Examples of Symfony DSNs include:

```dotenv
# Mailgun API (install symfony/mailgun-mailer and symfony/http-client)
MAILER_DSN='mailgun+https://API_KEY:DOMAIN@default'

# SMTP
MAILER_DSN='smtp://user:password@smtp.example.com:587?require_tls=true'

# Symfony failover transport
MAILER_DSN='failover(smtp://user:password@smtp.example.com:587 smtp://user:password@smtp-backup.example.com:587)'
```

Follow Symfony Mailer's DSN escaping rules for credentials containing reserved URI characters.

## Development

```sh
composer install
composer test
composer cs-check
composer stan
composer rector-check
```

The checks run PHPUnit, PHPCS, PHPStan at level 10, and Rector in dry-run mode. Coverage is collected separately with:

```sh
composer test-coverage
```

The CI coverage job requires a coverage driver and publishes a Clover report for `src/`.

## License

MIT. See [LICENSE](LICENSE).
