# Entries

Entries display values on a [Detail](details.md). Import them from `Laraloop\Details\Entries` and pass them to `Detail::schema()`. Their keys identify attributes or relationships, and `label()` sets the visible label.

## Basic readings

For a Post model with a title, integer view count and boolean featured flag:

```php
use Laraloop\Details\Entries\BooleanEntry;
use Laraloop\Details\Entries\NumberEntry;
use Laraloop\Details\Entries\TextEntry;

TextEntry::make('title')->label('Title');
NumberEntry::make('views')->label('Views');
BooleanEntry::make('is_featured')->label('Featured');
```

Add the columns and corresponding integer/boolean casts before using them. Text and Number support `formatUsing(fn ($value, $record) => ...)` for display text. Number formatting follows the active server locale; a formatter is appropriate for currency or exact domain-specific quantities.

## Badge, BadgeList and Link

For a string `status`, array-cast JSON `topics`, and nullable `source_url`:

```php
use Laraloop\Details\Entries\BadgeEntry;
use Laraloop\Details\Entries\BadgeListEntry;
use Laraloop\Details\Entries\LinkEntry;

BadgeEntry::make('status')
    ->options(['draft' => 'Draft', 'published' => 'Published'])
    ->variant('neutral');
BadgeListEntry::make('topics')->overflow(maxVisibleItems: 3);
LinkEntry::make('source_url')->openInNewTab();
```

Badge supports `options()`, `variant()` and `icon()`. Variant and icon can be value-and-record callbacks. `formatUsing()` overrides the mapped text. BadgeList preserves list order, accepts label mappings through `options()` and wraps by default. Its optional `overflow()` takes `minVisibleItems`, `maxVisibleItems` and `maxRows`.

Link uses the attribute as its URL unless `url()` supplies a string or callback. `formatUsing()` changes its text. HTTP, HTTPS and root-relative paths beginning with one `/` are accepted; null produces non-linked text. See [Columns](columns.md#link-and-image) for the matching presentation options.

## Date, DateTime, Time and Timestamp

Use `DateEntry` for a date-only attribute, `DateTimeEntry` for a cast date-time, and `TimeEntry` for a time string:

```php
use Laraloop\Details\Entries\DateEntry;
use Laraloop\Details\Entries\DateTimeEntry;
use Laraloop\Details\Entries\TimeEntry;
use Laraloop\Details\Entries\TimestampEntry;

DateEntry::make('published_on');
DateTimeEntry::make('published_at')->timezone('Europe/Zurich');
TimeEntry::make('opens_at');
TimestampEntry::make('created_at')->format('relative')->isLive();
```

These examples require the named attributes. DateTime defaults to the application timezone; `timezone()` overrides it. Date, DateTime and Time support `formatUsing()`.

Timestamp displays an instant in the browser's local time. It supports `format()`, `hasTooltip()`, `isLive()` and `autoThreshold()`, with the same [formats and defaults as TimestampColumn](columns.md#dates-and-times).

## Image and File

`ImageEntry` displays a public URL, or a protected stored image when a disk is configured:

```php
use Laraloop\Details\Entries\ImageEntry;

ImageEntry::make('cover_url')
    ->alt(fn ($value, $record) => $record->title)
    ->imageWidth(240)->ratio(16 / 9)->fit('contain');
```

Use an existing `cover_url` attribute. `src()` can replace its URL. Storage-backed images use `disk()` and optionally `fromJson()` instead, independently of their upload Field.

`FileEntry` displays a stored file using an explicit disk and metadata mapping. Follow [File Uploads](file-uploads.md#read-files-and-images) for protected file and image examples. File access is resolved through the Resource context; a storage path is not exposed as a public URL.

## Relation readings

`BelongsToEntry` and `BelongsToManyEntry` use the target Resource to label and link related records:

```php
use Laraloop\Details\Entries\BelongsToEntry;
use Laraloop\Details\Entries\BelongsToManyEntry;

BelongsToEntry::make('author')->resource(AuthorResource::class);
BelongsToManyEntry::make('tags')->resource(TagResource::class)
    ->overflow(maxVisibleItems: 3);
```

Define those Eloquent relationships and register both target Resources in the current Panel. See [Relation Fields](relation-fields.md#read-relations-in-tables-and-details) for inaccessible values, association keys and policy-controlled links.

Entries have no Table Column width or sorting settings. Arrange them through the Detail's [layout containers](details.md#sections-cards-and-grid).
