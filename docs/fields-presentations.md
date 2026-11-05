# Fields and readonly presentations

[Package guide](../README.md)

## Tokenizer and readonly presentations

`Tokenizer` edits an ordered list of distinct strings using local suggestions. Codes stay
separate from labels (including code `"0"`); `hasCreate()` also permits nonempty free text.
It uses the ordinary Form validation/fill cycle, including Resource pages and dialogs:

```php
use Laraloop\Forms\Fields\Tokenizer;

Tokenizer::make('channels')->options(['web' => 'Web', 'email' => 'Email', '0' => 'Other'])
    ->rules(['nullable', 'max:5']);
Tokenizer::make('keywords')->options(['review' => 'Review'])->hasCreate()
    ->description('Choose or create a keyword.')->rules(['nullable', 'max:8']);
```

Use an Eloquent `array` cast. Initial null is shown as `[]`; clearing saves `[]`.
An explicitly nullable request can save null. Missing or nonparticipating Fields do not
reset the model. Invalid stored lists raise an explicit Field error; invalid requests produce
Laravel errors on the Field key. No coercion, splitting or deduplication is performed.
The native control owns local search, creation trim and accessible feedback; no remote
lookup or creation of related records is involved.

The matching `Column` and `Entry` classes read Eloquent values independently of the Form:

```php
use Laraloop\Tables\Columns\{BadgeColumn, LinkColumn, ImageColumn, TimestampColumn};

BadgeColumn::make('status')->options(['draft' => 'Draft', 'published' => 'Published'])
    ->variant(fn ($value, $record) => $value === 'published' ? 'success' : 'neutral')
    ->icon(fn ($value, $record) => $value === 'published' ? 'laraloop:view' : null);
LinkColumn::make('title')->url(fn ($value, $record) => '/posts/'.$record->getRouteKey())
    ->openInNewTab();
ImageColumn::make('image_url')->alt('Landscape')->imageWidth(96)->ratio(2)->fit('contain')
    ->width(200);
TimestampColumn::make('created_at')->format('auto')->isLive()->autoThreshold(604800);
```

Use `BadgeEntry`, `LinkEntry`, `ImageEntry`, `TimestampEntry` from `Laraloop\Details\Entries`
for the same presentation in Details. `Badge` and `Link` support `formatUsing($value, $record)`;
the formatter takes precedence even on null. Otherwise scalar/Stringable text is supported;
Badge options map codes to labels. Badge variants are nonempty names from the extensible
Astryx theme, and icons use its existing catalog. Register custom theme variants in the host.

Link defaults to the attribute as its URL; Image defaults to the attribute as its source.
`url()`/`src()`/`alt()` accept constants or callbacks receiving the original value and record.
Final URLs must be absolute HTTP(S) or root-relative paths starting with a single `/`.
Queries and fragments are allowed; literal whitespace/control characters, backslashes,
protocol-relative URLs and other schemes are rejected before serialization. Encode path
spaces in the host. This check makes no network requests. Empty/null URL or image source is
absent; a Link without text has a placeholder and one without a URL displays ordinary text.
`openInNewTab()` uses the native accessible external-link behavior; links never infer Inertia
navigation or trigger a Table row Action.

Images are readonly: no upload, storage disk, proxy, fullscreen or custom failure handling.
`imageWidth` defaults to 96 positive pixels, independently of Column `width`/`minWidth`;
`ratio` defaults to 1 and must be finite/positive. `fit` accepts `cover` (default), `contain`
or `center`. Alt defaults to empty; absent sources render the ordinary placeholder.

Timestamp reads DateTime/Carbon objects and complete Eloquent date-time strings (years
0001–9999); strings without offsets use `app.timezone`. It serializes ISO with offset and
milliseconds without changing the model. Null is a placeholder; Unix numbers and date-only
strings are not accepted. Native Astryx formats are `relative`, `relative_short`, `auto`,
`date`, `date_long`, `date_weekday`, `date_time`, `time`, `system_date`, `system_date_time`,
`system_time`, `unix_seconds`. Defaults: `auto`, `hasTooltip(true)`, `isLive(false)` and
604800 seconds. `autoThreshold(0)` is valid. The browser/provider owns locale, local time,
relative text, hover and live updates; no HTTP polling is added. Existing Date/DateTime
presentations keep their server formatting and explicit timezone API unchanged.

## Multiline text and numbers

The PHP runtime requires **ext-intl**. Verify it with `composer check-platform-reqs`
on the CLI and the PHP runtime serving the application.

```php
use Laraloop\Forms\Fields\{Textarea, Number};
use Laraloop\Tables\Columns\NumberColumn;
use Laraloop\Details\Entries\NumberEntry;

Textarea::make('description')->rows(4)->rules(['nullable', 'max:2000']);
Number::make('quantity')->integer()->min(0)->rules(['required']);
Number::make('rating')->min(0)->max(5)->step(0.5)->rules(['nullable']);
NumberColumn::make('quantity')->sortable();
NumberEntry::make('rating')->formatUsing(fn ($value) => $value === null ? null : $value.' / 5');
```

Textarea uses Astryx TextArea, preserving newlines and common field metadata, participation
and server errors. `rows()` must be positive (default 3). Rules do not become a browser
`maxLength`; server validation remains authoritative.

Number uses Astryx NumberInput with its native draft, clear, blur and Enter behaviour.
Values are `number | null`: zero is a value, while a cleared nullable field is `null`.
PHP preparation accepts finite integers, floats and canonical numeric model strings,
including Eloquent decimal casts; localized numeric strings are not a PHP data format.
The Form domain is −9007199254740991 to 9007199254740991, with ordinary floating-point
precision, not arbitrary-precision decimal arithmetic.

`integer()` defaults to true when called; the default field is decimal. `min()`/`max()`
accept finite numbers or `null` to remove a bound. Their final interval must be nonempty,
including at least one integer in integer mode. `step()` is positive and finite (default 1).
It controls native increments, **not** a `multiple_of` rule: step 0.5 still allows 1.3.
Add `multiple_of:0.5` explicitly if required. The Laravel validator runs numeric and
application rules alongside field-local checks for integral values, bounds and the finite
safe domain. Numeric comparisons avoid float-to-string rounding; integer strings retain
Laravel's accepted syntax. Submitted values are not corrected before validation or replaced
in the validated output. Add `required` or `nullable` for application intent. Page Forms, Dialogs, panels and Action parameters
share these rules and the existing save path.

NumberColumn and NumberEntry format finite values on the server with Laravel Number,
the request locale and at most 15 fractional digits, without padding trailing zeroes.
Zero renders as zero; null uses the existing absence marker. Values beyond 15 fractional
digits may round for display. This is ordinary localized reading, not exact currency or
arbitrary-precision formatting; the Form's JavaScript range restriction does not apply
to server-rendered text. `formatUsing()` receives the original Eloquent value and model
before default formatting. Sorting still uses the database attribute.

## Multiple choices and badge lists

`MultiSelect` and `CheckboxList` are ordinary Form Fields. Both accept an option map and
persist ordered, distinct string codes through Eloquent `array` casts:

```php
use Laraloop\Forms\Fields\{MultiSelect, CheckboxList};
use Laraloop\Tables\Columns\BadgeListColumn;
use Laraloop\Details\Entries\BadgeListEntry;

MultiSelect::make('channels')->options(['0' => 'Other', 'web' => 'Web', 'email' => 'Email'])
    ->description('Choose distribution channels.')->rules(['max:3']);
CheckboxList::make('audiences')->options(['readers' => 'Readers', 'members' => 'Members']);
BadgeListColumn::make('channels')->options(['0' => 'Other', 'web' => 'Web', 'email' => 'Email'])
    ->width(240)->overflow(maxVisibleItems: 2);
BadgeListEntry::make('audiences')->options(['readers' => 'Readers', 'members' => 'Members']);
// Model casts: ['channels' => 'array', 'audiences' => 'array']; nullable JSON columns.
```

Initial null is presented as `[]`; clearing persists `[]`. Missing input or a Field excluded
from the operation does not overwrite an attribute. Explicit `nullable` allows submitted
null; `required`, `min` and `max` keep their Laravel array semantics. Structural validation
rejects scalars, associative arrays, nested/non-string values, duplicates and unknown codes,
with errors on the Field itself. Invalid persisted data, including unknown option codes,
raises a configuration exception instead of silently discarding choices. The code `"0"` is valid.
MultiSelector and CheckboxList keep native Astryx behavior. Description works on both;
labelTooltip is supported by MultiSelector only.

BadgeListColumn and BadgeListEntry are independent of Form Fields. They prepare `{items: string[]}`
on the server, map optional labels, preserve order and equal labels, and fall back to unknown
codes as plain text. Null/empty lists display `—`; incompatible data fails explicitly.
Default rendering wraps all neutral, read-only badges. `overflow(true, minVisibleItems: 0,
maxVisibleItems: null, maxRows: 1)` opts into native OverflowList; `overflow(false)` restores
wrapping. Limits are nonnegative integers, rows at least one; the native minimum takes
precedence over a smaller maximum. `+N` opens a Popover containing only hidden items. It does
not change the row selection or run the row Action. Colors, item icons and scalar formatters
are not part of this API.

All data Columns support `width(?int)` and `minWidth(?int)` in positive pixels; null removes
that override. No override leaves Astryx's flexible default (native minimum 60px). Only
minWidth maps to proportional sizing; width maps to fixed pixel sizing. A final minWidth
larger than width is rejected at serialization, regardless of setter order. Index, Related
and TableWidget share this mapping. Technical Action columns keep their own sizing;
maxWidth, resize and persisted widths are not provided.

## Temporal fields and filters

```php
use Laraloop\Forms\Fields\{Date, DateTime, Time};
use Laraloop\Tables\Columns\{DateTimeColumn, TimeColumn};
use Laraloop\Details\Entries\{DateTimeEntry, TimeEntry};
use Laraloop\Tables\Filters\{DateFilter, DateTimeFilter, TimeFilter, Operator};

Date::make('published_on')->min('2026-01-01')->max('2027-12-31')->rules(['nullable']);
DateTime::make('published_at')->timezone('Europe/Zurich')
    ->presentation('adaptive-bottom-sheet')->hourFormat('24h')
    ->timeIncrement(5)->timeOptionInterval(15)->rules(['nullable']);
Time::make('opens_at')->hasSeconds(false)->hourFormat('24h')
    ->min('08:00')->max('20:00')->increment(15)->rules(['nullable']);

DateTimeColumn::make('published_at')->timezone('Europe/Zurich');
TimeColumn::make('opens_at');
DateTimeEntry::make('published_at')->timezone('Europe/Zurich');
TimeEntry::make('opens_at');

DateFilter::make('published_on');
DateTimeFilter::make('published_at')->timezone('Europe/Zurich')
    ->operators([Operator::IS, Operator::IS_NOT, Operator::BEFORE, Operator::AFTER,
        Operator::IS_NULL, Operator::IS_NOT_NULL]);
TimeFilter::make('opens_at');
```

Declare an Eloquent `datetime` or `immutable_datetime` cast for `published_at`. Store `opens_at`
as an ordinary time string. The Form uses `YYYY-MM-DD`, local `YYYY-MM-DDTHH:mm:ss`, and
`HH:mm:ss`, respectively, or null. DateTime/Time also accept minute input, equivalent to
seconds `00`. Years are 0001–9999; impossible dates, DST gaps, offsets/epochs in Form input
and relative strings are rejected. DateTime input must remain within that year range after
conversion to the application timezone, for both Fields and Filters. `required`/`nullable`
remain host rules.

DateTime converts from the Field timezone to `config('app.timezone')` **on the server**, then
uses Eloquent `setAttribute()`, including casts/mutators. Database strings without an offset
are read in the application timezone; an explicit offset preserves its instant. Date and
Time never shift timezone. `timezone(null)` restores the application default at use time.
Column and Entry timezones are independent of the Field. Their default server text is a
localized date plus `H:i:s`, or only `H:i:s` for Time. The `<time>` machine value is ISO with
an explicit offset, or the clock string. `formatUsing($originalValue, $model)` changes only
text, not the machine value; null keeps the ordinary placeholder.

Seconds are enabled by default for Laraloop DateTime/Time. Hiding them changes editing only:
if the submitted local value equals the current prepared model value, fill does not rewrite
the attribute. This preserves stored fractions and either instant in a repeated autumn hour.
A real change at minute precision may reset seconds to zero. Missing keys are not filled.
For a **new** repeated local hour, PHP/Carbon's timezone resolution applies; there is no offset
selector. Store instants consistently (Laravel defaults to UTC): offset-free local database
strings cannot distinguish both occurrences by themselves. Microseconds are not editable.

`min()`/`max()` accept local strings or null and are inclusive server constraints, independent
of setter order. Inverted limits are configuration errors, including circular overnight Time
ranges. Limits do not distinguish repeated-hour offsets. Hour format defaults to `12h`;
DateTime `timeIncrement` accepts 1/5/10/15/30, and optional `timeOptionInterval` accepts
5/10/15/30/60 or null. Time `increment` accepts any positive integer. These UI steps/suggestions
do **not** enforce divisibility: a suggested 15-minute cadence still permits `10:07`.

Presentation defaults to Astryx `adaptive-native`; Date/DateTime also accept `popover`,
`bottom-sheet`, `native`, `adaptive-bottom-sheet`. Time also accepts `text-input`; its
`popover` is the native Astryx text control. Adaptation uses pointer capabilities, not the
shell breakpoint. Native OS pickers have their own limits; adaptive controls can retain the
Astryx surface for seconds/steps/suggestions. Forcing `native` does not guarantee every OS
supports those features. Laraloop does not normalize on blur or manage another input draft.

All three filters default to **IS only**; `operators()` enables the other comparisons shown
above. Date compares calendar days with `whereDate`. DateTime compares the selected second
(including stored fractions) and converts boundaries in PHP. Time uses native PowerSearch
minute precision: `10:07` includes `[10:07:00, 10:08:00)`. `HH:mm:00` is equivalent; nonzero
seconds in filter input are rejected. IS_NOT excludes null; BEFORE precedes the unit and
AFTER starts at the next unit. AFTER `23:59` is empty; upper domain boundaries are open.
`applyUsing()` receives a date string, a CarbonImmutable instant in the application timezone,
or an `H:i` clock string, respectively. Query grouping and authorized scopes remain intact.

Date/DateTime filters use native controls via the existing custom Filter registry; their
canonical tokens never convert through the browser timezone. The control's visible label is
hidden because PowerSearch already names the Field; its accessible name is retained.
Time uses the native PowerSearch editor. These adapters offer no Quick capability.
DateRangeFilter retains its existing contract.

`Form::validate()` returns local strings without converting all callback data. Automatic CRUD
and profile fill handle conversion; Action callbacks and custom Account `saveUsing()` that
own persistence also own interpretation of their validated local values. No implicit conversion
is added to those runners. PHP 8.3/Carbon and SQLite are the qualified local environment;
other host databases and physical OS pickers need their own verification.
