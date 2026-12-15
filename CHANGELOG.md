# Changelog

All notable changes to `siberfx/mail-sdk-kerioconnect` will be documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.2.0] - 2026-12-15

### Added

- `kerioconnect` mail transport for Laravel's mail manager: set `'transport' => 'kerioconnect'` on
  a mailer and Mailables, notifications and `Mail::raw()` send through Kerio. Per-mailer host,
  port, encryption and credentials override `kerioconnect.smtp`; blank values fall back to it.
- `Mail\KerioTransportFactory` and `Mail\SmtpDsn`, the builders behind that transport.
- `imap` config block (`KERIOCONNECT_IMAP_HOST`, `_PORT`, `_ENCRYPTION`) and
  `KerioConnect::imapConnection($username, $password)`.

### Changed

- Guzzle 8 is supported: `guzzlehttp/guzzle` is now `^7.5|^8.0`.
- `MailSender` builds its DSN with `SmtpDsn`: `encryption=ssl` now uses implicit TLS on any port,
  and empty-string credentials are left out of the DSN instead of producing `:@`.
- The test suite runs on Pest (`pestphp/pest` `^4.0|^5.0`) instead of PHPUnit directly.

## [1.1.0] and earlier

### Added

- First public release as `siberfx/mail-sdk-kerioconnect` under the MIT license.
- Contracts (`MailTransport`, `MailboxProvisioner`, `RpcClient`) bound in the container, so every
  component can be constructor-injected instead of reached through the facade.
- Auto-discovered service provider: no manual provider or alias registration.
- `kerioconnect.cache_store` config option to pin session/domain caching to a shared store.
- `php artisan about` section showing the resolved Kerio Connect endpoints.
- Feature test suite (Testbench) covering discovery, bindings, singleton scope and the facade.

### Changed

- Namespace moved from `CodeLabs\MailSdkKerioConnect` to `Siberfx\MailSdkKerioConnect`.
- Documentation, inline comments and exception messages translated to English.
- Config defaults no longer contain deployment-specific hosts; all values come from `.env`.
- Config is only published when running in console.
