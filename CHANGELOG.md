# Changelog

Changes to `semitexa/crud` that a consuming application can notice. Sections are
`## <version> — <date>` (newest first); `## Unreleased` collects changes until the
next release tag. This file is machine-read by `update:changelog` and the OS
"What's new" surface — keep entries short and operator-facing.

It begins with 2026.12.30.0435; what earlier releases changed is in their tags and pull requests.

## 2026.12.31.0130 — 2026-12-31

### Fixed
- On SQLite the command palette did not find a record by a text with `%`, `_` or a backslash in it: `50%` missed `Lamp 50% off`. It does now, as on MySQL.

## 2026.12.30.0435 — 2026-12-30

### Changed
- Nothing an application notices: a table made by hand in a test has the new column of `platform_user`.
