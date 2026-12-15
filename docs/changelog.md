# Changelog

[Package guide](../README.md)

## 1.0.0

Build an administration panel for a Laravel 13 application. Register Panels and
Resources in PHP, use Laravel policies to control access and manage records with
Tables, Forms, Details and Actions. The package includes the React and Inertia
runtime, compiled themes, TypeScript declarations and a tool for packaging
your own extensions.

### Installation and updates

Use PHP 8.3 or later in the 8.x series with `intl`, Composer 2, a configured
database and session authentication. Copy the private repository address from
your Laraloop account. Pair `laraloop/laraloop` 1.0.0 with `@laraloop/core`
1.0.0 from the included `frontend/laraloop-core-1.0.0.tgz`. Install the peers
listed in that archive, including Astryx Core and Neutral 0.7.24.

Follow [Host integration](installation.md) to build your app. For updates and
clean installs, keep both lockfiles and [install PHP first](installation.md#update-and-reinstall).

### Known limitations

- A number, date or time control can reject your input locally. Saving immediately
  can show **Saved** for the previous value. If you changed a DateTime day and
  entered an invalid time, the new day can be saved with the previous time.
  [Correct the input](forms.md#check-numbers-and-dates-before-saving) before
  saving and reopen the record to check both values.
- After you activate a record tab with Enter, keyboard focus can leave the tab
  list. Use Tab or Shift+Tab to focus the active tab again before using the arrow keys.

### Verification scope

The release installation and upgrade checks use PHP 8.3, Laravel 13.46.0,
SQLite and Chromium on macOS. The core test suite also ran on PHP 8.4 and 8.5
with SQLite. Selected browser paths were checked in Firefox. Safari was not
tested. These checks do not cover every supported database or browser combination.
