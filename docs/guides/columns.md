# Columns

Columns turn model attributes into readable Table cells. Their names identify values; their labels are the headings readers see. Import them from `Laraloop\Tables\Columns` and place them in `Table::columns()`.

## Text, Number and Boolean

For a Post model with `title`, integer `views` and boolean `is_featured` attributes, use:

```php
use Laraloop\Tables\Columns\BooleanColumn;
use Laraloop\Tables\Columns\NumberColumn;
use Laraloop\Tables\Columns\TextColumn;

TextColumn::make('title')->label('Title')->sortable();
NumberColumn::make('views')->label('Views')->sortable();
BooleanColumn::make('is_featured')->label('Featured');
```

Declare integer and boolean model casts for the last two values. `NumberColumn` formats using the active server locale and supports up to 15 fractional digits; use a dedicated formatter when displaying currency or an exact financial quantity.

Text and Number support `formatUsing(fn ($value, $record) => ...)`. It receives the raw value and model and returns the display text, including null when no text should be shown. Formatting does not change sorting or stored values.

## Badge and BadgeList

Use a Badge for a short state. Add a string `status` column with application values such as `draft` and `published`:

```php
use Laraloop\Tables\Columns\BadgeColumn;

BadgeColumn::make('status')
    ->options(['draft' => 'Draft', 'published' => 'Published'])
    ->variant(fn ($value) => $value === 'published' ? 'success' : 'neutral');
```

`icon()` accepts an [icon name](icons.md) or a callback receiving value and record. `formatUsing()` overrides the mapped text, even when it returns null.

`BadgeListColumn` displays a list-valued attribute. Give its model attribute an `array` cast. It supports the same `options()` label mapping and preserves item order and duplicate labels:

```php
use Laraloop\Tables\Columns\BadgeListColumn;

BadgeListColumn::make('topics')
    ->options(['news' => 'News', 'tutorial' => 'Tutorial'])
    ->overflow(maxVisibleItems: 2);
```

Lists wrap by default. Opt into native overflow with `overflow()`, optionally setting `minVisibleItems`, `maxVisibleItems` and `maxRows`. These are display limits, not limits on stored values.

## Link and Image

`LinkColumn` reads a URL from its attribute unless `url()` supplies one. For a nullable `source_url` string:

```php
use Laraloop\Tables\Columns\LinkColumn;

LinkColumn::make('source_url')
    ->formatUsing(fn ($value) => $value === null ? null : 'Read source')
    ->openInNewTab();
```

A URL may be HTTP, HTTPS or a root-relative path beginning with one `/`. Protocol-relative URLs and other schemes are rejected. `url()` also accepts a value-and-record callback; null renders non-linked text.

For a public `cover_url` attribute:

```php
use Laraloop\Tables\Columns\ImageColumn;

ImageColumn::make('cover_url')
    ->alt(fn ($value, $record) => $record->title)
    ->imageWidth(120)
    ->ratio(16 / 9)
    ->fit('cover');
```

The default image width is 96 pixels and ratio is 1. `fit()` accepts `cover`, `contain` or `center`. `src()` can override the URL with a string or callback. For protected storage, use `disk()` and optionally `fromJson()` instead of `src()`; see [File Uploads](file-uploads.md#read-files-and-images).

## Dates and times

Import `DateColumn`, `DateTimeColumn` and `TimeColumn` for date-only, date-time and time-only attributes. Use suitable model casts for dates and date-times; keep a time-only value as a string. `DateTimeColumn::make('published_at')->timezone('Europe/Zurich')` renders in the specified timezone, otherwise the application's timezone. These readings follow the semantics in [Date and Time Fields](date-time-fields.md).

`TimestampColumn` is useful for an instant such as `created_at`:

```php
use Laraloop\Tables\Columns\TimestampColumn;

TimestampColumn::make('created_at')->format('relative')->isLive();
```

Timestamp uses the browser's local time. Its default format is `auto`, with a tooltip and no live refresh. `autoThreshold(604800)` sets the relative-to-absolute cutoff in seconds. Formats are `relative`, `relative_short`, `auto`, `date`, `date_long`, `date_weekday`, `date_time`, `time`, `system_date`, `system_date_time`, `system_time` and `unix_seconds`. Use `hasTooltip(false)` to suppress the tooltip.

## Files and relations

`FileColumn` displays a protected stored file. Configure its disk and storage metadata independently of the upload Field, following [File Uploads](file-uploads.md#read-files-and-images).

`BelongsToColumn` and `BelongsToManyColumn` read relationships using the destination Resource. See [Relation Fields](relation-fields.md#read-relations-in-tables-and-details) for configuration, access checks and links. Relational Columns cannot be sortable.

## Column width

Every Column accepts `width(240)` and `minWidth(160)` in positive pixels; null removes that setting. These affect the Table Column, whereas `imageWidth()` sizes the image inside it. There is no `maxWidth()` or drag-to-resize setting.

For equivalent values outside a Table, use [Entries](entries.md) in a Detail.
