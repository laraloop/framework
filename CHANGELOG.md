# Changelog

[Package guide](README.md)

## 1.0.0

Build an administration panel for a Laravel 13 application. Register Panels and
Resources in PHP, use Laravel policies to control access and manage records with
Tables, Forms, Details and Actions. The package includes the React and Inertia
runtime, compiled themes, TypeScript declarations and a tool for packaging
your own extensions.

### Installation and updates

Use PHP 8.3+ with intl and Laravel 13. Install `laraloop/laraloop` from Packagist
and `@laraloop/core` from npm, both at 1.0.0. Follow [Installation](docs/guides/installation.md).

### Known limitations

- A number, date or time control can reject your input locally. Saving immediately
  can show **Saved** for the previous value. If you changed a DateTime day and
  entered an invalid time, the new day can be saved with the previous time.
  [Correct the input](docs/forms.md#check-numbers-and-dates-before-saving) before
  saving and reopen the record to check both values.
- After you activate a record tab with Enter, keyboard focus can leave the tab
  list. Use Tab or Shift+Tab to focus the active tab again before using the arrow keys.

### Verification scope

The release installation and upgrade checks use PHP 8.3, Laravel 13.46.0,
SQLite and Chromium on macOS. The core test suite also ran on PHP 8.4 and 8.5
with SQLite. Selected browser paths were checked in Firefox. Safari was not
tested. These checks do not cover every supported database or browser combination.
