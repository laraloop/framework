# Action Presentations

An Action's placement determines where its control appears. A Resource Action's presentation determines whether it opens a page, Dialog or panel. Neither changes authorization.

## Primary and placement

`primary()` marks the main header Action. At most one Action in a header group may be primary, checked before authorization. `CreateAction` is primary by default; set `primary(false)` before choosing another. Hidden primary Actions do not promote a secondary Action. Row and bulk groups reject primary declarations.

`placement('inline', 'menu')` shows an Action inline on desktop and in the menu on mobile. `placement('menu')` uses the menu at both sizes. The accepted values are `inline` and `menu`; a primary Action cannot use menu placement.

Without an override, the primary header Action is inline and secondary header Actions use the menu. Row View/Edit are inline on desktop, while other row Actions use the menu; mobile rows use the menu. Bulk Actions are inline on desktop and in the bulk menu on mobile.

`icon('laraloop:view')->iconButton()` creates an icon-only control while retaining its accessible label. It requires a resolved icon. See [Icons](icons.md) for the shared icon catalog.

## Resource Forms in a Dialog

In `PostResource::table()`, import these classes and set the Action groups:

```php
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;

->standaloneActions([CreateAction::make()->dialog()])
->rowActions([ViewAction::make(), EditAction::make()->dialog()])
```

This fragment continues the Table definition. Create/Edit reuse the Resource's ordinary Forms, validation, upload pipeline and save hooks. Page presentation remains the default, restored by `dialog(false)`.

The Dialog contains the Form and Save/Cancel. Edit Form header Actions remain on the full page. Successful Save closes it, clears Table selection and refreshes the current Index or supported Related tab once, preserving list criteria. Validation keeps values and reveals the first invalid tab. A failed refresh never resends a successful write.

Cancel and Escape close without saving; processing blocks dismissal and duplicate submission. On compact touch devices, the Form opens in a BottomSheet according to the native compact-touch rule. The chosen surface remains stable during resize and is reconsidered on reopening. A narrow mouse viewport can still use a Dialog.

## Read-only Detail Dialog

A row `ViewAction` can use the same opt-in:

```php
use Laraloop\Actions\ViewAction;

ViewAction::make()->dialog();
```

It displays the authorized Detail schema with Close and Open full page. Closing preserves the mounted Table, selection, URL and scroll without a write or refresh. The full page retains Detail Actions and Related tabs; those are not mounted inside the read-only Dialog. There is no direct nested View-to-Edit Dialog flow.

## Resource panels and row activation

To keep a record beside the Table, use `panel()` on Create, View or Edit:

```php
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;

->standaloneActions([CreateAction::make()->panel()])
->rowActions([ViewAction::make()->panel(), EditAction::make()->panel()])
->rowAction('view')
```

Append this fragment to the Table. `rowAction()` must identify a declared View or Edit Action. A row activates only its enabled, server-presented Action; nested controls retain their own interactions.

The resizable panel occupies the Table area on desktop and replaces the Table on mobile. Form values and errors survive viewport changes. Closing or replacing a dirty panel Form offers Continue editing or Discard changes. This local check does not guard reload, browser exit or unrelated page links. Panel size and open state are not stored in the URL.

`panel()` and `dialog()` select one presentation: the last call wins, and passing false restores page navigation.

## Supported contexts

Overlays are supported for Table standalone Create and row View/Edit, including supported HasMany Tables. They are rejected for Detail/Edit headers, bulk Actions and arbitrary command or URL Actions. HasOne supports page Edit only; a BelongsToMany Related View opens the target's ordinary Detail.

Action parameter and confirmation Dialogs belong to [command execution](actions.md#action-parameters). They are separate from Resource Form and Detail overlays and do not use the compact-touch Form adaptation. All preparation and submission requests repeat scope and policy checks.
