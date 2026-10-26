# @laraloop/core

Compiled React/Inertia runtime for the Laraloop PHP package. The public package contains ESM,
TypeScript declarations and prepared Astryx/Neutral CSS. Import from the package, never from `src`.

```tsx
import { createLaraloopApp } from '@laraloop/core';
import '@laraloop/core/style.css';

void createLaraloopApp();
```

The host provides compatible React, React DOM, Inertia React, Astryx, Neutral and StyleX peer
dependencies from `package.json`. Vite compiles the host entry; a StyleX transformation plugin
is not required. The runtime renders the three generic pages and an Astryx AppShell.

## Local renderers

```tsx
import { createLaraloopApp, type FieldRendererProps } from '@laraloop/core';
import '@laraloop/core/style.css';
import { TextArea } from '@astryxdesign/core';

function Paragraph({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string>) {
  return (
    <TextArea
      label={field.label}
      htmlName={field.name}
      value={value}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
    />
  );
}

void createLaraloopApp({
  configure({ registerField }) {
    registerField('example:paragraph', { form: Paragraph });
  },
});
```

The PHP field must emit this type and the matching value/props contract.
`configure` also provides `registerColumn(type, { cell })` and
`registerEntry(type, { content })`. Their public props are `CellProps<TCell, TProps>` and
`EntryRendererProps<TContent, TProps>`. Core and extensions share the same registries.
Registries are isolated per app bootstrap; duplicates and missing types throw readable errors.
Registration does not grant server permissions. Generic TypeScript parameters are not runtime
validation of a PHP payload.

Public types include `FieldData`, `FieldValue`, `FormData`, `ColumnData`, `RowData`, `TableData`,
`EntryData`, `DetailData`, and `RegistryConfigurator`. `RowData.actions` replaces the former row
links; page actions provide header/bulk catalogs while the structural Index link remains separate. The [PHP package](../README.md) describes
server configuration, authorization and value semantics.

## Custom filter editors

`configure` also exposes `registerFilter<TProps>(key, { Editor, getString })` for PowerSearch
custom values. `FilterEditorProps<TProps>` includes the native `value`, `onChange`, `isDisabled`
and `placeholder` plus the PHP configuration in `props`. `FilterRegistration<TProps>` types the
whole registration; `getString(value, props)` supplies the token summary. Values retain their
native JSON-string representation. Native filter controls do not require registration.
See the [Table query API and segmented example](../README.md#table-search-sorting-and-filters).

## Build and qualify

From the monorepo root, `pnpm build:core` emits `dist/index.js`, declarations and `dist/style.css`.
`pnpm test:consumer` builds and packs the package, then installs that tarball in a new temporary
consumer with its peers. It runs TypeScript and Vite without a workspace or source aliases.
This is a development archive, not a published release. Commercial distribution remains separate.

For development, follow the [Playground guide](../../../apps/playground/README.md).

## Icons and feedback

The bootstrap provides `laraloop:create`, `laraloop:view` and `laraloop:edit`, alongside native
Astryx icons. Override or add icons through the native theme contract:

```tsx
import { createLaraloopApp } from '@laraloop/core';
import { Newspaper, Send } from 'lucide-react';
import '@laraloop/core/style.css';

void createLaraloopApp({
  theme: { icons: { 'app:publish': <Send />, 'app:posts': <Newspaper /> } },
});
```

Declare `lucide-react` directly in the host when importing it. The core bundles its three imports
and does not require a new Lucide peer. `LaraloopTheme` exposes only `icons`. Native Theme and
LayerProvider supply layers and toast; no additional icon registry is needed.

Public action types are `ActionData`, `ActionOrigin`, `ActionTarget`, `ActionInvocation`,
`ActionSubmission`, `ActionFormData` and `BulkSelection`. Actions use the existing Form renderers.
Selection is local to the page; parameters, confirmation and feedback use native Astryx surfaces.
See the [PHP action API](../README.md#resource-actions) for permissions and execution semantics.

## Persistent shell and Index view

Resource navigation resolves its optional PHP `icon()` through the same `theme.icons` catalog.
When no icon is declared, a label initial keeps the native collapsed item reachable, with its full accessible name.
The Inertia layout keeps Astryx AppShell and the native collapsible SideNav mounted across pages;
Resource pages own their heading, commands and LayoutContent. The shell fills the viewport.
Index uses a fixed header/footer with scrollable content on desktop; on mobile its auto-height
layout scrolls in the AppShell main. Both regions stay marked for Inertia history restoration.
Form/Detail keep their fill layout. No manual scroll restoration or parallel media query is added.

One Theme and LayerProvider live in the persistent layout, using the theme created once at
bootstrap. Native SideNav persists resize/collapse under the per-Panel autoSaveId
`laraloop:${panel.key}:sidebar`. The color hook stores `light`, `dark` or `system` at
`laraloop:${panel.key}:color-mode`, falling back to System when storage is invalid/unavailable.
Astryx owns live OS resolution and overlay theming. The host bootstrap API is unchanged.
AppLayout owns the shell directly. Cross-Panel navigation loads a new document; the middleware
includes Panel identity in Inertia's version while retaining native asset versioning. Links
between Panels should use document navigation, while internal Resource links remain Inertia.

`TableData.pagination` includes `pageSizeOptions`; `TableQueryData.requestedPerPage` represents
only an explicit validated URL choice. `ActionOrigin.query.per_page` is optional. The internal
ResourcePagination presents server data and callbacks; ResourceTable owns cells/plugins, not
navigation. No pagination preference is persisted in browser storage.

`TableQueryError.source` identifies the parameter boundary; TableFilters displays only `filters`
errors. Index chooses EmptyState text and callbacks, and ResourceTable accepts the presentation
as `emptyState` without owning visits. With zero rows it returns that presentation directly so
column minimum widths do not push the recovery offscreen on mobile.

View options uses native Astryx column settings/sticky plugins, density, Popover and BottomSheet.
Only data columns are configurable; the adapter isolates technical keys without changing public
`ColumnData.key`, `RowData.cells` or server sort parameters. View state lives in the keyed Index,
separate from criteria and selection, with no provider, remember/storage API or server request.
See [presentation behavior](../README.md#resource-icons-and-table-presentation) for the defaults and limits.

## Index selection and presentation

`ActionData.primary` identifies the standalone primary without inspecting its name. The core
shares `ActionButton` rendering between the primary slot and overflow lists. Compact Index
composition uses AppShell mobile context below 768px; touch detection remains independent for native surfaces.

`BulkSelection` is `{ mode: 'ids', ids: string[] }` or
`{ mode: 'all', included: string[], excluded: string[] }`. Keys are model route keys.
`selectionView` is the server-confirmed selected view or null; the Index URL carries its JSON
in `selection` with explicit JSON `filters`. The existing Inertia query hook handles visits,
page resets and history. The selection hook retains IDs across filters and clears a global
selection on unrelated criteria changes. No record cache or selection persistence is added.

The selection menu and filter toggle use native Astryx controls. Filter values remain visible
but read-only in a selected view or global selection. The long global summary can truncate on
compact screens; its accessible label and native tooltip retain the complete description.
