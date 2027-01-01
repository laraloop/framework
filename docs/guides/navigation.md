# Navigation

A Panel automatically lists its authorized Resources. Customize the navigation when you want to group those pages or add links to your application.

## Group Resources

In `AdminPanel.php`, add these imports and a `navigation()` method. `PostResource` must already be registered by `resources()` in the same Panel:

```php
use Laraloop\Navigation\NavigationItem;
use Laraloop\Navigation\NavigationSection;

public function navigation(): array
{
    return [
        NavigationSection::make('content')->label('Content')->items([
            NavigationItem::resource(PostResource::class),
        ]),
        NavigationItem::make('website')->label('Open website')->url('/'),
    ];
}
```

Sections contain Items, not other Sections. Resource Items organize existing registrations; they do not register a Resource again. Unassigned Resources follow in the default Resources group. An enabled Dashboard appears first, and empty groups are omitted.

`label()` and `icon()` change a menu item's presentation. Resource permissions still decide whether it appears. Custom links load a full document in the same tab, and the host must authorize their destinations.

### Named registrations

If the Panel registers `PostResource` more than once, identify the registration explicitly:

```php
use Laraloop\Navigation\NavigationItem;

NavigationItem::resource(PostResource::class, registration: 'review')
    ->label('Review posts');
```

Use this expression in the navigation array or a Section's `items()`. It refers to `PostResource::make('review')` from [Defining Resources](resources.md#keys-slugs-and-registration-names). Missing, ambiguous or repeated references are configuration errors. Resource Items cannot set a custom URL.

## Panel switcher

After registering both `AdminPanel` and `EditorialPanel`, add this method to the source Panel. Import the other Panel class if it lives in a different namespace:

```php
public function switchablePanels(): array
{
    return [AdminPanel::class, EditorialPanel::class];
}
```

Every allowed alternative needs an explicit `homeUrl()`. Each destination uses its own guard and Panel access Gate; inaccessible alternatives are hidden. Declare the reverse list on the other Panel when users should be able to return. Switching Panels loads a full document. The menu is omitted when there is no allowed alternative.

The Panel's `icon()` supplies its heading and switcher icon. Return a registered icon key, or null to omit it. See [Icons](icons.md).

## Global search

The Panel's Search command, also available with Cmd/Ctrl+K, finds authorized pages. Record search is opt-in per Resource and separate from [Table search](tables.md#search-and-sorting).

In `PostResource.php`, add this import and method to search the existing `title` column:

```php
use Laraloop\Search\GlobalSearch;

public function globalSearch(): ?GlobalSearch
{
    return GlobalSearch::make()
        ->searchable(['title'])
        ->limit(5);
}
```

Use direct text columns, not accessors or relationship paths. Results use the Resource's record title and icon. To show an optional description, add `descriptionUsing(fn (Post $record): ?string => $record->excerpt)` and import `App\Models\Post`; this variant needs an `excerpt` attribute.

Record lookup starts after two trimmed characters. It uses the shared Resource query and checks `viewAny` and `view`, without inheriting `indexQuery()` or current Table filters. The limit applies to candidates before per-record authorization, so fewer results may appear. Results open the ordinary Detail page.

This is a short list without pagination, totals or relation search. Page destinations come from the Panel navigation; custom links are not included. Table search and the public documentation site's search are separate features.
