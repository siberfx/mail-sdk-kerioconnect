# Changelog

All notable changes to `siberfx/mail-sdk-kerioconnect` will be documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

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
