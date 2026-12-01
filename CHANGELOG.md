# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-12-01

### Fixed
- The part's file (`js/runtime/signal-microsoft.js`) is kept out of the platform's JavaScript bundles by the module's view configuration (`etc/view.xml`). The consent runtime holds the part already, so a page that loads the bundles downloaded it a second time.

## [1.0.0] - 2026-11-30

### Added
- Microsoft consent signals for the consent runtime: `ad_storage` for the advertising tag (UET) and `ad_Storage` / `analytics_Storage` for the session-analytics tag (Clarity), the default before either tag runs, then the stored consent and every change; Clarity's cookies erased when every key is withdrawn.
- The advanced implementation (tags load and adapt) and the basic one (tags held back by blocking rules until their category is allowed).
- An implementation and a category of their own for the advertising tag and for the session-analytics tag. A tag with none set follows the shared implementation and the shared category.
- Each tag is its own blocking rule source (`microsoft_uet`, `microsoft_clarity`) and describes itself on the consent admin's blocking pages.
- Microsoft's first-party cookies and storage keys in the consent catalogue of known trackers.
- A row for each tag in the consent setup wizard's Blocking step: a switch between the basic and the advanced implementation, and a select for the tag's category. A row shows the shared implementation and category while the tag's own hold none, and is read-only while the module or the tag is switched off.
- Admin wording in `en_US` and 25 more locales, machine-translated.
