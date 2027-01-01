# @laraloop/core

Install `@laraloop/core@1.0.0` with `laraloop/laraloop:1.0.0`. See [Installation](https://github.com/laraloop/framework/blob/main/docs/guides/installation.md) for peer dependencies, Vite configuration and updates.

Compiled React/Inertia runtime for the Laraloop PHP package. The public package contains ESM,
TypeScript declarations and prepared Astryx/Neutral/skin CSS. Import from the package, never from `src`.
This README is the distributed frontend contract; PHP references named below live in the
separately installed `laraloop/laraloop` Composer package.

```tsx
import { createLaraloopApp } from '@laraloop/core';
import '@laraloop/core/style.css';

void createLaraloopApp();
```

The host provides the versions of React, React DOM, Inertia React, Astryx Core, Neutral
and StyleX declared in this package's `peerDependencies`. Vite compiles the host entry.
The core build uses `@stylexjs/unplugin` before React to compile its own styles.
Astryx/Neutral remain precompiled dependencies. Core overrides are appended to the public
`style.css` after the existing reset/base/theme layers. Hosts import that file once.
An extension author using `stylex.create()` in host sources still needs their own compiler.
The runtime renders the generic Resource pages and Account Settings in an Astryx AppShell.
Account uses the shared Field registry (including Password), with one page per registered Form.
Profile, Password, optional Language and custom forms use Panel data without synthetic Resource properties.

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
`EntryRendererProps<TContent, TProps>`. Core and extensions share the same registries. The runtime registers `textarea` and `number`
fields plus `number` columns and entries; no host registration is needed.
Registries are isolated per app bootstrap; duplicates and missing types throw readable errors.
Registration does not grant server permissions. Generic TypeScript parameters are not runtime
validation of a PHP payload.

The public `FieldValue` union includes `number`; Number fields pass `number | null` and
Textarea passes `string`. Numeric cells/entries receive server-formatted `{ text: string | null }`.

Public types include `FieldData`, `FieldValue`, `FormData`, `ColumnData`, `RowData`, `TableData`,
`EntryData`, `DetailNode`, `DetailData`, and `RegistryConfigurator`. `RowData.actions` replaces the former row
links; page actions provide resolved header/bulk groups while the structural Index link remains separate. The PHP package README describes
server configuration, authorization and value semantics.

## Multiple values and badge lists

`FieldValue` also includes `string[]`. Core registers `multi-select` (MultiSelector) and
`checkbox-list` (CheckboxList/CheckboxListItem) separately from Filter renderers. Their
`MultipleOptionsProps` contains `options: {value: string; label: string}[]`; changes flow
through the existing Form state and validation transport.

`BadgeListContent` (`{items: string[]}`) and `BadgeListProps` (optional `overflow` with
minVisibleItems, nullable maxVisibleItems and maxRows) are exported for compatible extensions.
The core `badge-list` Column and Entry registrations share a presentation component;
labels are already prepared by PHP. Each overflow trigger owns its native Popover, so the
inert measurement copy never opens with the visible trigger. There is no extra fetch or
list state. Only hidden badges appear in the Popover.

`ColumnData.width?` and `minWidth?` are optional positive pixel metadata, outside renderer
props. The shared builder omits width by default, uses proportional sizing for a minimum,
and pixel sizing for width. It does not impose a global 140px minimum. These contracts are
also checked by the standalone tarball consumer, without a host StyleX compiler.

## Filter renderers

`configure` exposes `registerFilter<TValue = string, TProps = Record<string, unknown>>()`:

```tsx
registerFilter('app:segmented-select', {
  powerSearch: {
    component: SegmentedSelectFilter,
    getString: (value, props) =>
      props.options.find((option) => option.value === readValue(value))
        ?.label ?? value,
  },
  quick: SegmentedSelectQuickFilter,
});
```

This registration fragment assumes the host defines `SegmentedSelectFilter`,
`SegmentedSelectQuickFilter` and `readValue`; they are application code, not core exports.
`FilterRendererProps<TValue, TProps>` includes `value: TValue | null`, `onChange`, optional
`isDisabled`, `placeholder` and PHP configuration in `props`. `FilterRegistration<TValue, TProps>`
types the registration. Both capabilities are optional, but at least one is required. One compatible
component may serve both; a Quick-only wrapper may add clear without changing PowerSearch.
Duplicate keys and requested missing capabilities throw. Registrations remain local to each bootstrap.

Quick core uses `string | null` for enum and `readonly string[] | null` for enum_list; an empty
list clears the condition. Custom values remain opaque JSON strings on both surfaces; string
`"null"` is distinct from null. PHP custom descriptors use `{ type: 'custom', renderer, props }`.
Quick uses the final default operator; repeated or incompatible conditions remain advanced until
a choice replaces only that field's conditions. `getString` formats the PowerSearch token.
Native PowerSearch controls do not require registration; bootstrap registers core Quick controls
as `enum` and `enum_list`. The registry and props remain separate from Form Fields.
See the Table query API (`docs/tables-filters.md` in the Composer package) for the PHP definition.
Column-header filter surfaces remain future work.

## Build and qualify

From the monorepo root, `pnpm build:core` compiles the included themes with the native Astryx CLI, then emits `dist/index.js`, `dist/themes.js`, shared ESM chunks, declarations and `dist/style.css`.
`pnpm test:consumer` builds and packs the package, then installs that tarball in a new temporary
consumer with its peers. It runs TypeScript and Vite without a workspace, source aliases or host
StyleX compiler, then checks actual filter/sticky styles in Light/Dark with Chromium.
This check runs locally without publishing.

These build and qualification commands are contributor commands for a monorepo checkout,
not installation steps for the distributed frontend archive.

## Panel themes

Override `Panel::theme(): string` in PHP to choose a theme. Its default is `laraloop:neutral`.
The included keys are `laraloop:neutral`, `laraloop:petrol`, `laraloop:sage`, `laraloop:sand`,
`laraloop:indigo`, `laraloop:plum` and `laraloop:terracotta`. The same choice applies to
protected pages, guest authentication and overlays. Light/Dark/System remains a separate
per-Panel preference; there is no user-facing skin selector.

`@laraloop/core/themes` exports compiled native `neutralTheme`, `petrolTheme`, `sageTheme`,
`sandTheme`, `indigoTheme`, `plumTheme` and `terracottaTheme`. Their CSS is included in
`@laraloop/core/style.css`. Import these definitions when extending an included theme:

```ts
// themes/ocean/oceanTheme.ts — authoring source, not passed to the bootstrap
import { defineTheme } from '@astryxdesign/core/theme';
import { petrolTheme } from '@laraloop/core/themes';

export const oceanTheme = defineTheme({
  name: 'app-ocean',
  extends: petrolTheme,
  tokens: { '--radius-container': '16px' },
});
```

Compile in the authoring project using the Astryx CLI version that matches the installed
`@astryxdesign/core`. Check that version with `pnpm list @astryxdesign/core --depth 0`.

```sh
pnpm exec astryx theme build themes/ocean/oceanTheme.ts
```

Import the generated `app-ocean.js` and `app-ocean.css`, not `oceanTheme.ts`:

```tsx
import { createLaraloopApp } from '@laraloop/core';
import '@laraloop/core/style.css';
import { appOceanTheme } from './themes/ocean/app-ocean.js';
import './themes/ocean/app-ocean.css';

void createLaraloopApp({
  theme: { presets: { 'app:ocean': appOceanTheme } },
});
```

The PHP Panel can then return `app:ocean`. The host owns the custom CSS import and, in a
TypeScript Vite project, its usual `vite/client` CSS declarations. Neither `astryx init`
nor a StyleX compiler is required to consume compiled themes. Theme authoring and the
consumer build can run in separate projects.

`LaraloopTheme` accepts optional `presets: Record<string, DefinedTheme>` and `icons`.
The `laraloop:` key namespace is reserved. Unknown requested keys, invalid/uncompiled
values and conflicting CSS names fail explicitly. A selection key differs from its CSS
name: Neutral is `neutral`, included skins use `laraloop-SKIN`, and custom names must be
unique. Catalogs and icon composition belong to each bootstrap; imports are not mutated.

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

Declare `lucide-react` directly in the host when importing it. The core bundles its default icon imports
and does not require a new Lucide peer. Theme icons are retained, missing Laraloop defaults are added,
then host `theme.icons` overrides take precedence. Native factories and icon variants are preserved. Native Theme and
LayerProvider supply layers and toast; no additional icon registry is needed.

Public action types are `ActionData`, `ActionOrigin`, `ActionTarget`, `ActionInvocation`,
`ActionSubmission`, `ActionFormData` and `BulkSelection`. Actions use the existing Form renderers.
Selection is local to the page; parameters, confirmation and feedback use native Astryx surfaces.
ActionData contains resolved record labels/icons, not callback expressions or policy instructions.
ActionFormData includes nullable `form` and `dialog`; a present Form requires dialog metadata.
`useHttp` prepares parameters and current dialog text, while `useForm` submits the command.
If preparation returns null, the existing action owner opens AlertDialog or submits once from
that active response callback. Closing/superseding a preparation cancels it and ignores late
responses. No submission is triggered by a render effect, and no empty Form is fabricated.
See the PHP action API (`docs/actions.md` in the Composer package) for permissions and execution semantics.

## Resource Form Dialogs

The PHP Table opt-in `CreateAction::make()->dialog()` / `EditAction::make()->dialog()` emits
`ActionData.behavior = { kind: 'resource-form', formUrl }`. Buttons and overflow items use the
same Table action owner; the interaction is separate from command parameters and never invents
an `ActionInvocation`. Page presentation remains the default.

The local `forms/ResourceFormDialog/` components load and submit JSON with Inertia `useHttp`,
reusing FormSchema, registries and useFormLayout. The server supplies the authorized Form,
operation, Resource title and submit URL/method. Only the Form and Save/Cancel appear; Edit
header actions are not mounted. A native Astryx Dialog with Layout/LayoutContent owns scrolling.
Pending reads are cancelled on close, late responses are ignored, and a pending write blocks
close/repeated submission. There is no parallel form store or provider.

On confirmed JSON success the existing action owner closes and clears Table selection, then
one `router.reload()` refreshes the current page and delivers its existing flash feedback.
Index and Related use the same flow; criteria stay in the current page URL. A failed reload
never repeats the write. Validation errors remain in useHttp and reveal the affected tab;
other failures use public banners. See the PHP guide (`docs/dialogs-panels.md` in the Composer package)
for authorization, hook and error boundaries.

## Resource Detail Dialogs

`ViewAction::make()->dialog()` emits `{ kind: 'resource-detail', detailUrl }` from Table rows.
The same action owner opens `details/ResourceDetailDialog/ResourceDetailDialog`, keyed by URL,
without an ActionInvocation. The native info Dialog contains a level-2 title, DetailSchema
with Section headings starting at level 3, Close and an Inertia Open full page link.

`actions/useResourceDialogPreparation` shares only JSON GET negotiation, cancellation and
public failure/session handling with ResourceFormDialog. Each domain checks its own minimal
payload. No Form submit logic, cache, provider or public registry is added. Close uses the
existing action-owner focus fallback and never the CRUD success/reload/selection-clear path.
The underlying Table stays mounted; the full Detail page retains its actions and relations.

## Persistent shell and Index view

Resource navigation resolves its optional PHP `icon()` through the same `theme.icons` catalog.
When no icon is declared, a label initial keeps the native collapsed item reachable, with its full accessible name.
The Inertia layout keeps Astryx AppShell and the native collapsible SideNav mounted across pages;
Resource pages own their heading, commands and LayoutContent. The shell fills the viewport.
Index, Detail, Related and Form use fill layouts with fixed headers/footers and scrollable
content on both desktop and mobile. Scroll regions remain marked for Inertia history restoration. No manual scroll restoration or parallel media query is added.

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
See presentation behavior (`docs/tables-filters.md` in the Composer package) for the defaults and limits.

## Index selection and presentation

`ActionData.primary` identifies the primary for Index, Detail and Edit without inspecting its name. The core
shares action dispatch between buttons and native adaptive menus. `ActionData.placement` carries
resolved `desktop` and `mobile` positions (`inline` or `menu`) from PHP. HeaderActions, RowActions
and BulkActionsToolbar select the current position using AppShell; they do not infer defaults
from Action keys or iconOnly. Inline buttons preserve label/icon configuration; menu items show
labels even for iconOnly Actions. Empty menus are omitted and order within each group is stable.
See the PHP package's presentation documentation for defaults and override examples.
Compact composition uses AppShell mobile context below 768px; touch detection remains independent
for native surfaces. Many inline header/row commands remain an explicit host configuration with
limited space; only the bulk group wraps, using native shrinkable Stack items.

`BulkSelection` is `{ mode: 'ids', ids: string[] }` or
`{ mode: 'all', excluded: string[] }`. Keys are model route keys. Selection belongs to the
confirmed Panel, Resource and filters; ordinary page, sort and page-size visits preserve it.
A different search, invalid criteria or a new Resource/Panel clears it. Native Inertia history
remounts the page and clears this local state; no persistence or restoration is added.
There is no selection parameter in Index URLs or Action origins. Bulk preparation/submission
still carries `target.selection`.

While selected, the muted toolbar shows bulk actions, a secondary summary, **Select all**
and an X icon button with **Clear selection** tooltip. Actions wrap on desktop and use an
adaptive Bulk actions menu on mobile by default; explicit placement can change either position. The controls remain ordered summary, Select all, Clear.
Global selection hides Select all and shows All selected with the exclusion count; it does
not request a matching count. Search and its toggle are absent while selected; clearing
selection restores the prior open/closed state. View settings remain independent.
When a deselection excludes every loaded key and the loaded page contains the complete nonempty
result, selection clears. Partial pages cannot establish that fact from the exclusion count alone.

Index renders feedback, Action errors, toolbar and table as siblings in the native content
flow, so Toolbar/Section edge compensation respects the actual preceding banner.

## Record pages and Detail schema

`DetailData.schema` is an ordered union of `DetailNode`: `kind: 'entry'` retains EntryData;
`kind: 'section'` has key, label, nullable description and child schema; `kind: 'grid'` has
columns (positive integer or `{ minWidth, max }`) and child schema. Only Entry `type` selects
a registered renderer. A layout registry or host page file is not needed.

ResourceDetailPage and ResourceRelationPage share ResourceRecordLayout: parent identity,
header actions, feedback and native navigation TabList with Inertia links. Server props select
the active link. Heading and commands share one row at every viewport; long titles truncate
to one line and retain their full accessible name. Native tab overflow keeps links
reachable. Record pages are keyed by Panel, registration and route key. Detail and Edit share the small
ResourceRecordHeading composition: placement-aware secondary actions and explicit primary, without a back button.
Edit uses ResourceLayout's header slot to preserve Form content padding. CRUD and Action processing
remain mutually blocked; no extra provider, state machine or public presentation API is introduced.

ResourceTableContent and useTableSort share column/cell presentation and native sorting.
Index and Related retain their own criteria, view settings and selection. RelationTable uses
the effective Table groups and the existing server capability filter (CRUD navigation and record/bulk commands).
The parent header remains independent. ResourcePagination, Table controls and Action execution
are shared without a parallel cache or capabilities framework. Related record commands reuse
useActions and ActionSurface in the row, child Detail and child Edit. Contextual endpoints and
child route keys come from PHP; no dedicated Related dialog or client protocol is needed.
Action parameters remain separate from preserved, unsaved CRUD input. The parent header still
uses the parent's ordinary commands and origin.

See the PHP guide (`docs/details-relations.md` in the Composer package) for declarations,
access rules and replacement semantics. The Playground registers `app:post-status` through
`registerEntry`, using the same typed Entry contract as core renderers.

## Core style development

The two core overrides use native `controlXstyle`/`xstyle` slots: active filters keep the input
border/focus and add token background/weight; sticky Table cells use the page surface token.
Astryx's precompiled layout helpers remain unchanged. `pnpm --filter @laraloop/core dev` rebuilds
JS/CSS in watch mode. Vitest uses the same official compiler's Rollup transform without browser
CSS/HMR transport; a server-rendered table regression exercises that transform. The root's
`test:consumer` builds a tarball, installs it in an isolated Vite host without a StyleX compiler,
and checks actual active-filter and sticky-cell styles in Light/Dark in Chromium.

## Localization runtime

The bootstrap installs one native Astryx `InternationalizationProvider` above the persistent
application layout. Core components and extensions use `useTranslator` from
`@astryxdesign/core/i18n`; no Laraloop translation hook or extra library is required.
Messages are configured in PHP, not in the frontend registry. See the
localization guide (`docs/localization.md` in the Composer package) for catalog shape, overrides and fallback.
The distributed bundle includes the native Italian catalog through Astryx's public locale export.

## Authentication pages

`createLaraloopApp()` also resolves `Auth/Login`, `Auth/ForgotPassword` and `Auth/ResetPassword`.
They use a guest AuthLayout with native Center/Card/stacks, the same Theme/color-mode preference
and LocalizationProvider, without AppShell, navigation or Resource props. No new bootstrap option,
public renderer or host compiler is required. Their fixed forms use Inertia `useForm`; the shell
logout is a normal CSRF POST so host authentication can return a non-Inertia document.
See Panel authentication (`docs/authentication.md` in the Composer package) for the PHP opt-in and session boundary.

## Widgets

Dashboard is a built-in Inertia page with the same persistent AppShell. Its PHP configuration
supplies initial data; each Widget uses Inertia `useHttp` only when its period changes.
A successful read replaces the whole payload, while failures retain confirmed values and
show a local translated message. Pending selectors are disabled and unmount cancels the read.
No host client, cache or chart setup is required. Recharts 3.9.2 and react-is 19.3.1 are normal
core dependencies; Recharts remains an external ESM import until the host bundles it.

A local Widget uses the same per-app registry as Counter, Goal, Partition, Chart and TableWidget:

```tsx
import {
  createLaraloopApp,
  WidgetCard,
  type WidgetRendererProps,
} from '@laraloop/core';
import '@laraloop/core/style.css';

function Summary({
  widget,
  periodControl,
  isLoading,
  error,
}: WidgetRendererProps<{ text: string }>) {
  return (
    <WidgetCard
      heading={widget.label}
      description={widget.description}
      actions={periodControl}
      isLoading={isLoading}
      error={error}
    >
      {widget.data.text}
    </WidgetCard>
  );
}

void createLaraloopApp({
  configure({ registerWidget }) {
    registerWidget('app:summary', { content: Summary });
  },
});
```

`registerWidget<TData, TProps>` accepts `WidgetRendererProps<TData, TProps>`; duplicate and
missing types fail explicitly. `WidgetData` carries key, type, label, description, props,
period options/selection, periodLabel, reloadUrl and data. Server-formatted text is separate
from numeric values used for progress and sparkline. The public CounterData, CounterProps,
GoalData, PartitionData/PartitionProps, ChartData/ChartProps, TableWidgetData, WidgetColor,
DashboardNode and DashboardPageProps types describe the built-in families/page.

`WidgetCard` exports heading, accessible fallback label, description, actions, children,
footer, isLoading and error. It owns a single Astryx Card; do not wrap it in another Card.
The Dashboard owns Grid placement. An extension renders its periodControl, loading and errors
and follows the same accessibility contract; it does not add a branch to DashboardPage.
Counter preserves null gaps in its Recharts line and exposes a text description; Goal clamps
only the native bar. Values, period options and comparison text are already localized by PHP.

The catalog renders Partition bars/donuts, Chart line/area/bar series and read-only TableWidget
cells using native Astryx/Recharts. PHP supplies aligned numeric data and display text; only
Chart axis ticks format locally. Custom Columns registered through `registerColumn` work in
TableWidget without a Resource, selection plugins or toolbar. The compiled package includes
these renderers and styles; the host needs no internal source aliases or StyleX compiler.

### Temporal renderer contracts

The bootstrap registers `date-time` and `time` independently as Fields, Columns and Entries.
`FieldValue` is unchanged: temporal Form values are local strings or null. `DateFieldProps`,
`DateTimeFieldProps`, `TimeFieldProps` and `TemporalFilterProps` are exported from `@laraloop/core`.
Date/DateTime/Time fields explicitly map supported props to the native Astryx inputs. Only
undefined becomes null on change; the renderer does not convert timezones, round seconds or
keep a second draft. PHP owns validation, conversion, unchanged-value fill and read formatting.
Reading renderers reuse the `{text, datetime}` DateValue contract and semantic `<time>`.

`date` and `date-time` Filter registrations provide **powerSearch only**. They use the current
custom JSON string envelope and native DateInput/DateTimeInput, with the visible label hidden
and the accessible name retained. The decoder safely handles malformed JSON; calendar validity
remains server-owned. Tokens show the canonical date/local date-time without `new Date()` or
browser timezone formatting. The native `time` descriptor needs no registry entry and has
minute precision. No temporal Quick capability is implied. The compiled package includes all
registrations; consuming hosts need no additional compiler or wrapper.

## Tokenizer and readonly value renderers

The core registers `tokenizer` as a Field, and `badge`, `link`, `image`, `timestamp` independently
as Column and Entry types. Form/Table/Detail containers use the existing registries, including
TableWidget and Form/Detail dialogs or panels. Extensions use the same registration APIs.

Public payload types: `TokenizerFieldProps`, `BadgeContent`, `LinkContent`/`LinkProps`,
`ImageContent`/`ImageProps`, `TimestampContent`/`TimestampProps`. `FieldValue` already supports
`string[]`; Tokenizer projects codes to public Astryx SearchableItem values and emits only
ids. A missing option label falls back to its id, preserving free or invalid values for
correction. Selection remains in the common Form state. The source is local and memoized.

Readonly adapters delegate to small shared Value components. Native Link handles external
navigation, AspectRatio owns image fit, and Timestamp owns formatting, hover and live timers.
These renderers consume the existing locale/theme provider and compiled CSS. They introduce
no host compiler, private Astryx imports, generic Value registry or new endpoint. PHP APIs,
URL restrictions and defaults are documented in the package README (`docs/fields-presentations.md` in the Composer package).

## File and Image Resource Fields

Core registry types `file` and `image` use Astryx FileInput (input/dropzone); Image adds
Thumbnail and an owned, revoked object URL for its local preview. `FileDraft` is the typed
`keep | remove | replace` union; replace contains a real browser File. `CurrentFile` is
separate server presentation data. `FieldValue` keeps its existing primitive/list types
and adds this union without becoming unknown. Public `FileFieldProps` and `FileContent`
are available for extensions. File Column/Entry use a normal download link, not an Inertia
visit; nullable content has the usual empty placeholder.

The Resource page and overlay share the internal payload preparation helper. Inertia
useForm/useHttp remain responsible for transport, validation errors and dirty state. The
helper selects multipart and POST method spoofing only for new files and preserves empty
lists with the reserved Resource marker. It is not a public extension API. FileInput's
native validation, labels, tooltip, description and layout behavior are preserved.

## Relation selection and readings

`belongs-to-many` is registered independently as a Field, Column and Entry; `belongs-to`
keeps its existing Field and adds Column/Entry renderers. The multi-select Field uses native
Astryx Tokenizer/TypeaheadItem and the existing `useHttp` options transport. Its Form value
is `string[]`; `selectedOptions` and locally selected options provide labels separately.
Selections from successive searches survive validation, removal and Form reset. It does
not expose free-text creation or add a remote source to the ordinary `tokenizer` Field.

Public types: `RelationOption`, `BelongsToManyProps`, `RelationReadItem` (`label`, nullable
`url`), `RelationListContent` (`items`) and `RelationListProps` (optional overflow).
`BelongsToOption` remains available. Register specializations through the ordinary
Field/Column/Entry registries; no coordinator type switch is required.

Single readings use text or a link; multiple readings use neutral Astryx Tokens without
remove controls, in the native list/overflow composition shared with BadgeList. Authorized
Tokens have real links, preserving modified clicks and opening in a new tab; Tokens
without a URL are non-interactive. BadgeList keeps its existing presentation. Relation links stop row-click propagation. A null
single value or empty list renders a dash. The server owns query scope, titles, link
permissions and placeholder values. See the package README for the PHP and persistence
contracts; host compilers or CSS patches are not required.
