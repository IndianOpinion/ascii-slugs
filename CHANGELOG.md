# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project
uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed

- `wp ascii-slugs status` accepted any flag and argument and exited 0,
  because it has no options and WP-CLI checks flags only against a
  synopsis. It now exits 1 with WP-CLI's `Parameter errors:` message (#14).
- README: the Composer install now adds the GitHub repository as a `vcs`
  source with `"no-api": true` before `composer require`, and says the
  Packagist listing is pending. The bare `composer require` failed (#6).
- The library and the plugin no longer call `ctype_alpha()` or
  `ctype_digit()`, which `composer.json` did not declare. On a PHP built
  or run without ctype (`php -n` on most distributions) most titles,
  including `Hello World` and `नमस्ते भारत`, ended in a fatal error. They now use plain byte and
  PCRE checks, so PCRE stays the only extension the package needs.

### Planned

- `wp ascii-slugs repair --keep-modified` (see docs/ARCHITECTURE.md, D6).
- Built-in tables for Sinhala, Meetei Mayek, Ol Chiki and Tibetan.
- A faster first slug per request on slower hosts: the 0.5 ms budget
  depends on the host. On a busy shared 2 vCPU VM with PHP 8.3.6 it is not
  met (0.6 ms at best, 1.25 ms at the median, with OPcache), and there a
  faster table load alone cannot reach it. On an 8 vCPU host with PHP
  8.4.28 it is met (0.24 ms at best, 0.31 ms at the median). See
  docs/ARCHITECTURE.md, section 5.

### Changed

- Performance figures re-measured over 400 requests and given as fastest
  and median; the table load is about 0.28 ms of the first call, not
  0.45 ms. Figures are given per host. New `examples/benchmark-request.php`
  reproduces them; its summary counts only the lines that decoded as
  timing rows and fails when there are none (#4).

## [0.1.0] - 2026-11-13

### Added

- Library `IndianOpinion\AsciiSlugs` with no dependencies: `Slugger`,
  `SlugOptions`, `SlugResult`, `Transliterator`, `ScriptTable`,
  `ArrayScriptTable`, clocks and typed exceptions. Usable through Composer
  or one `require` of `bootstrap.php`.
- Built-in tables for Devanagari, Bengali-Assamese, Gurmukhi, Gujarati,
  Odia, Tamil, Telugu, Kannada, Malayalam, Arabic script with Urdu rules
  (plus a 20-word Urdu exception list), Cyrillic, Greek and Latin with
  diacritics. Tables load on first use.
- Optional ICU transliteration through `intl` for other scripts, with the
  modes `auto`, `never` and `prefer`.
- Readability floor and a dated SHA-256 hash fallback.
- Uniqueness helper for use outside WordPress.
- WordPress plugin: `sanitize_title` main path, `wp_unique_post_slug`
  safety net, a `pre_term_slug` guard that keeps stored term slugs when the
  term edit screen sends them back decoded, filters and actions for every
  default, kill switch constant `ASCII_SLUGS_DISABLED`.
- WP-CLI commands `preview`, `status`, `audit` and `repair` (dry run by
  default).
- Site Health Info section with `intl` availability and the count of
  percent-encoded slugs, skipped above 100,000 published posts
  (`ascii_slugs_site_health_scan_limit`).
