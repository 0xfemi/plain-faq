# Changelog

All notable changes to this plugin are recorded here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the plugin uses [Semantic Versioning](https://semver.org/). The README explains [what counts as breaking for a block](README.md#versioning).

Each entry says what a site owner will notice, not only what changed in the code.

## [Unreleased]

## [1.0.0] - 2026-12-13

### Added

- FAQ block (`plain-faq/faq`). The server renders each question as a native `<details>` element, with no front-end JavaScript.
- Settings panel: heading level for questions (h2 to h6, or none), open the first question, and only one open at a time.
- Block supports: wide and full alignment, text, background and link colour, margin, padding, font size and line height.
- Optional FAQPage structured data, off by default. It is printed once per page, combines every FAQ block that has it on, and drops duplicate questions.
- `plain_faq_schema` filter to change or switch off the structured data.
- Translation template (`languages/plain-faq.pot`). Editor strings load from the bundled `languages` folder.

### Requirements

- WordPress 6.6 or later, PHP 7.4 or later.

[Unreleased]: https://github.com/0xfemi/plain-faq/compare/v1.0.0...develop
[1.0.0]: https://github.com/0xfemi/plain-faq/releases/tag/v1.0.0
