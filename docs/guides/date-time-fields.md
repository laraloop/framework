# Dates and Times

Choose Date for a calendar day, Time for a clock value and DateTime for an instant presented in a chosen timezone. Their values and storage requirements are different.

Check both parts of a DateTime before saving. If you change the day and enter `25:00`, the control can reject the time. Saving immediately can store the new day with the previous time. A rejected date or time can also leave the entire previous value in place, even when you see **Saved**. Enter a valid value within the allowed range, check that the error clears and save. Reopen the record and verify the day and time in the displayed timezone. If either is wrong, correct it and save again.

## Date

Add a nullable date column named `published_on` to `posts`. Place this Field in the Post Form schema, with its import at the top of the Resource:

```php
use Laraloop\Forms\Fields\Date;

Date::make('published_on')->label('Publication date')
    ->min('2026-01-01')->max('2027-12-31')
    ->rules(['nullable']);
```

The Form value is `YYYY-MM-DD` or null. Date does not shift timezone. Limits are inclusive, and impossible dates are rejected on the server. Use dates appropriate to your application's actual publication window.

## DateTime

Add a nullable datetime column named `published_at` and an Eloquent `datetime` or `immutable_datetime` cast. Add this Field to the schema:

```php
use Laraloop\Forms\Fields\DateTime;

DateTime::make('published_at')->label('Publish at')
    ->timezone('Europe/Zurich')
    ->hourFormat('24h')
    ->timeIncrement(5)
    ->timeOptionInterval(15)
    ->rules(['nullable']);
```

The user edits a local date and time in the Field timezone. PHP converts it to `config('app.timezone')` during filling, then assigns it through Eloquent. Store instants consistently; UTC is Laravel's default. `timezone(null)` restores the application timezone.

The Form accepts local `YYYY-MM-DDTHH:mm:ss` strings, also allowing minute precision with seconds `00`. It does not accept an offset, epoch or relative phrase. Invalid dates and daylight-saving gaps are rejected. For a newly entered repeated autumn hour, PHP/Carbon resolves the ambiguity; there is no offset selector.

## Time

Add a nullable time column named `opens_at`. Keep it as a clock string rather than a datetime cast:

```php
use Laraloop\Forms\Fields\Time;

Time::make('opens_at')->label('Opens at')
    ->hasSeconds(false)->hourFormat('24h')
    ->min('08:00')->max('20:00')->increment(15)
    ->rules(['nullable']);
```

Time accepts `HH:mm:ss` or null, and minute input means seconds `00`. It never shifts timezone. Bounds are inclusive and must form a nonempty interval; an overnight range is not represented by an inverted min/max pair.

## Precision and controls

DateTime and Time show seconds by default. `hasSeconds(false)` changes editing precision. An unchanged prepared value preserves the stored value, including finer precision; a real minute-level edit may reset seconds to zero. Microseconds are not editable.

`hourFormat()` accepts `12h` (default) or `24h`. DateTime `timeIncrement()` accepts 1, 5, 10, 15 or 30; `timeOptionInterval()` accepts 5, 10, 15, 30, 60 or null. Time `increment()` accepts a positive integer. These steps guide input; they do not enforce divisibility on the server.

`presentation()` defaults to `adaptive-native`. Date and DateTime also accept `popover`, `bottom-sheet`, `native` and `adaptive-bottom-sheet`. Time additionally accepts `text-input`. Adaptive controls use pointer capabilities; native OS pickers differ in their support for seconds and suggestions.

## Reading and filtering

Declare `DateColumn`, `DateTimeColumn` or `TimeColumn` independently in a Table, and the matching Entry in a Detail. A DateTime Column or Entry has its own `timezone()`; it does not inherit the Field setting. See [Columns](columns.md#dates-and-times) and [Entries](entries.md#date-datetime-time-and-timestamp).

[Temporal Filters](filters.md#filter-types) have their own comparison precision. In an Action callback or custom Account save, validated local values are not automatically converted by a Resource save: the callback owns their interpretation and persistence.
