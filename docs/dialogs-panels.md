# Resource Dialogs and panels

[Package guide](../README.md)

## Resource Forms in Dialog

Create and Edit open a page by default. Opt in on the Table action:

```php
Table::make()
    ->standaloneActions([CreateAction::make()->dialog()])
    ->rowActions([ViewAction::make(), EditAction::make()->dialog()]);
```

`dialog(false)` restores the page presentation. It is supported only for Create in
`Table::standaloneActions()` and Edit in `Table::rowActions()`, including HasMany tables.
View supports the read-only presentation described below. Detail/Form header actions, bulk
actions and arbitrary URL/command actions reject this option. Labels, icons, primary status and permissions keep their existing behavior.

Declare the Form once with `form()`, `createForm()` or `editForm()`. The Dialog reuses its
fields, layouts, tab error handling and custom renderers, with Save/Cancel and a header close button. Actions
configured on the Edit Form remain on the full page. Typeahead and Select keep native popovers;
there are no nested CRUD dialogs, dirty guards or inline BelongsTo creation.

The existing Create/Edit and store/update routes negotiate JSON for `Accept: application/json`
without `X-Inertia`. Direct links and Inertia page visits keep the original page/redirect flow.
JSON preparation is authorized; saving repeats the same authorization, query, validation,
Related parent/BelongsTo checks and `beforeSave`/`afterSave` cycle. The UI option does not grant
access or create an ActionRunner command.

Only a JSON `{ "saved": true }` response closes the Dialog, clears Table selection and reloads
the current Index or Related tab once through Inertia. URL, filters, sort and pagination stay
with that page; Create/Edit URLs do not carry return criteria. The existing page feedback
consumes server notifications, defaulting to Saved when the successful request has no toast.
A failed write leaves no success notification from that request. Reload failure never resends
an already successful write.

Validation keeps values and reveals the first invalid tab. Other errors use a public Banner;
a session error offers document navigation to sign in again. A save error can follow a completed
write (for example an `afterSave` exception), so there is no automatic retry. Cancel/Escape
close without saving; closing during submission is blocked and duplicate submissions are ignored.
The Dialog uses native Astryx sizing and scrolling, with an internal 800px desktop width.
Its native DialogHeader displays the operation and loaded record subtitle; tabs remain
in the Layout header, and footer commands align to the end. At opening, Astryx’s public
compact-touch rule selects a tall BottomSheet: a coarse pointer with width below 768px
or height below 500px. A narrow mouse
viewport still uses Dialog. Resizing keeps the chosen surface and the same Form draft/errors;
closing and reopening reevaluates the media condition. Submission prevents dismissal.
This adaptation does not apply to Action parameters, confirmations or read-only Detail.

All CRUD save paths (page, Related and JSON) share a translated Saved toast after
`afterSave()`, unless the host already supplied one. Validation retains field errors and
shows one Banner summary, using public general errors when available. There is no second
local success message.

## Resource Details in Dialog

View opens a full page by default. Opt in only on Table row actions, including HasMany:

```php
Table::make()->rowActions([
    ViewAction::make()->dialog()->icon('laraloop:view')->iconButton(),
    EditAction::make(),
]);
```

`dialog(false)` restores navigation. The existing show route returns `{ title, detail }`
for `Accept: application/json` without `X-Inertia`, using the same authorized record and
Detail schema as the page. Panel, Resource, record and Related membership checks still apply;
readable trashed records remain readable. The UI flag does not grant access.

The Dialog reuses Entry renderers, Section and Grid with native Astryx focus, sizing and scroll.
It shows Close and, after loading, Open full page. Closing leaves the mounted Table, URL,
criteria, selection and scroll intact, without a write, success callback or list reload.
Open full page visits the same show URL through Inertia. Detail actions and relationship tabs
appear only on that page; there is no nested Dialog, direct View-to-Edit transition or Drawer.

Form and Detail share only the JSON GET loader, cancellation and public loading/session errors.
Payload guards stay local to each domain, and the Form submit remains separate. Failed or
unexpected reads show a public Banner and Close; no technical exceptions or automatic retry.

## Resource panels and row activation

```php
Table::make()
    ->standaloneActions([CreateAction::make()->panel()])
    ->rowActions([ViewAction::make()->panel(), EditAction::make()->panel()])
    ->rowAction('view');
```

`panel()` and `dialog()` select one presentation; the last call wins, and either setter with
false returns to page navigation. The same group restrictions apply: standalone Create, row
View/Edit, including Related tables. `rowAction(string $name)` must reference a declared View
or Edit action; an invalid definition fails even for an empty list. Each row uses only its
server-presented, enabled action, with the same dispatch as its button. Click, Enter and Space
activate it; nested controls keep their own interactions.

The native resizable panel occupies only the table band on desktop, preserving the full-width
collection header/footer. On mobile it replaces the table and uses the AppShell breakpoint.
It reuses the Dialog JSON preparation and submission, not another CRUD endpoint; values, errors
and tabs survive a viewport change. Closing or replacing a dirty panel Form offers Continue
editing / Discard changes. Processing blocks close/replacement. This local check does not guard
page links, reload or browser exit, and does not change Dialog dismissal. No panel URL parameter
or size persistence is added. Page/Dialog configurations remain available.
