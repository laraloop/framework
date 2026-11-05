# Panels and navigation

[Package guide](../README.md)

## Panel navigation

A Panel needs only its existing `resources()` definition. Dashboard, when enabled, appears first;
a translated **Resources** group contains the remaining authorized Index links. Empty groups are
omitted. A Resource's registration key identifies the active page, including its Detail and Form.

Customize only the destinations you want to organize. This does not register Resources again:

```php
use Laraloop\Navigation\NavigationItem;
use Laraloop\Navigation\NavigationSection;

public function navigation(): array
{
    return [
        NavigationSection::make('content')->label(__('Content'))->items([
            NavigationItem::resource(PostResource::class),
            NavigationItem::resource(CommentResource::class)->label(__('Discussion')),
        ]),
        NavigationItem::make('host')->label(__('Open host'))->url('/host'),
    ];
}

public function switchablePanels(): array
{
    return [AdminPanel::class, EditorialPanel::class];
}

public function homeUrl(): string
{
    return url('/'.$this->path().'/dashboard'); // This Panel enables Dashboard.
}
```

Unassigned Resources still follow in **Resources**. `navigation()` accepts Sections and standalone
Items in order, evaluated in the current request. A Section contains only Items, without nested
Sections. Link and Section labels default to their local key; explicit labels must not be empty.
Icons use the existing catalog through `icon('app:icon')`. Custom links without an explicit icon
use `laraloop:external-link` (Lucide ExternalLink), including in the collapsed sidebar.
Links require a non-empty URL and
load a complete document in the same tab. Their permissions remain the host's responsibility.

`NavigationItem::resource(PostResource::class, registration: 'archived')` selects an existing
named registration; omit the name only when the class is unambiguous. `label()` and `icon()`
override menu presentation only. A Resource Item cannot set `url()`. Missing, ambiguous or
repeated Resource references, repeated link/Section keys and nested Sections are configuration
errors, even for denied destinations. `viewAny` still filters explicit Resource Items. The menu
never changes the registration's common/index query or replaces route authorization.

The TopNav uses `Panel::icon(): ?string`, default `laraloop:layout-panel-left` (Lucide
LayoutPanelLeft). Return another catalog key to customize it, or `null` to omit the Panel icon
in both heading and menu. Resource icon defaults remain separate.

`switchablePanels()` defaults to `[]` and names already registered Panel classes. Alternatives
must authenticate and pass `accessLaraloopPanel` with their own guard. The current Panel appears
once, without a link; it does not need `homeUrl()` merely to display itself. Every other allowed
destination must define an explicit home. Duplicate, missing or ambiguous Panel references are
configuration errors. Declare the reverse list on the other Panel when users need to return.
The menu is omitted when there is no allowed alternative. Each change loads a new document;
sidebar and color-mode preferences stay scoped to their Panel.

Internal Dashboard/Resource links continue to use Inertia. The command palette projects only
these pages from the same ordered navigation tree, excluding custom links; Account remains
available separately. No additional frontend registration or navigation store is required.
Try the [Panel navigation demo](../../../apps/playground/docs/panels.md#panel-navigation-demo).

## Global search

Protected Panel pages provide a native CommandPalette through the Search icon or Cmd/Ctrl+K.
Dashboard, authorized Resource Index pages and an enabled Account are searchable locally.
Record search is opt-in, independent of Table search, filters and `indexQuery()`:

```php
use Laraloop\Search\GlobalSearch;

public function globalSearch(): ?GlobalSearch
{
    return GlobalSearch::make()
        ->searchable(['title', 'slug'])
        ->limit(5)
        ->descriptionUsing(fn (Post $record): ?string => $record->slug);
}
```

Use non-empty lists of direct text column names. The Resource's existing `recordTitle()` and
icon present each authorized result; no frontend registration is needed. When no Resource icon
is configured, sidebar and palette use the catalog's `laraloop:table-2` fallback. The default method
returns `null`, the default limit is five candidates, and descriptions are optional plain text.
The common registration query preserves Eloquent scopes, eager loading and ordering; group
host `orWhere` conditions as usual. `viewAny` precedes record queries and `view` precedes result
presentation. Denied candidates are not replaced by scanning more records.

The Panel endpoint `GET /{panelPath}/_search?q=...` accepts up to 500 characters and starts record
search after two trimmed characters. `%`, `_` and `!` are literal text. SQL collation determines
case/accent matching. Results open the ordinary Detail URL with the registration and native route
key, independently of ViewAction placement. This is a short candidate list, without totals,
pagination, ranking, relation search or a cache. `_search` is reserved as a Resource slug.

The palette uses a cancellable 150 ms debounce, retains local pages on read failure, and closes
on navigation. An empty list shows the native loading message while a search is pending;
“No results” is shown only after completion. A failed read replaces the empty message when no pages match; otherwise a
native footer notice accompanies the still-selectable local pages. Cmd/Ctrl+K ignores typing surfaces and an already open modal. Existing navigation
and dirty-form behavior remain unchanged. Try the [isolated search demo](../../../apps/playground/docs/panels.md#global-search-demo).
