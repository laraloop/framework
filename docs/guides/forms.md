# Forms and Validation

A Form declares the Fields available for an operation. Laraloop renders them, validates their submitted values on the server and returns errors to the same Form.

## Define the Resource Form

Add these imports and method to `PostResource.php`. This example uses the `title` column from [Quick Start](quick-start.md):

```php
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;

public function form(FormContext $context): Form
{
    return Form::make()->schema([
        Text::make('title')->label('Title')->rules(['required', 'max:200']),
    ]);
}
```

The schema accepts Fields and supported [layout containers](form-layouts.md). Field names are flat model attributes and must be unique throughout the definition. Layout nesting does not change input names.

## Create and Edit

By default, Create and Edit use `form()`. For a single difference use `onlyOnCreate()` or `onlyOnEdit()` on the Field. An excluded Field is omitted from presentation, validation and assignment.

For substantially different Forms, override the operation method. For example, add a nullable `editor_note` text column, then add these imports and method to the Resource:

```php
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Fields\Textarea;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;

public function editForm(FormContext $context): Form
{
    return Form::make()->schema([
        Text::make('title')->label('Title')->rules(['required', 'max:200']),
        Textarea::make('editor_note')->label('Editor note')->rules(['nullable', 'max:1000']),
    ]);
}
```

This replaces the common Form for Edit; schemas are not merged by Field name. `createForm(FormContext $context): Form` provides the corresponding Create override.

The context contains the operation and current model, plus the request, Panel and Resource configuration in CRUD. Use normal PHP when a definition needs to depend on that context. Avoid keeping request-specific models in shared static configuration.

## Server validation

Fields contribute structural rules. `rules()` adds application rules, such as `required`, `nullable` or a Laravel Rule object. A later call replaces earlier application rules.

A nullable Field also needs storage that permits null. Laravel's normal request middleware trims strings and converts empty strings to null. Use casts for booleans, numeric values and lists as described in [Fields](fields.md#model-casts).

A control can reject a number, date or time before the server sees it. If you replace a quantity of 10 with `-` and submit immediately, you can see **Saved** for 10. A DateTime can also save a new day with the previous time. Correct the input and wait for the error to clear before clicking Save or pressing Enter. Reopen the record to verify the stored value, including [both parts of a DateTime](date-time-fields.md).

When the server rejects a submitted value, the Form keeps the input and displays the server errors. On failure, the first erroneous Field is focused and its tab is revealed. CRUD uses the `laraloopResource` error bag. Rules remain authoritative on the server; they are not automatically translated into a client validator.

Only participating validated attributes are filled. The model is saved after validation completes; see [Saving Records](saving-records.md) for hooks and failure behavior. Use [Laravel validation](https://laravel.com/framework/docs/13.x/validation) for application rules rather than inventing another rule format.

## Width and other Form contexts

The default Form body width is 720 pixels. `Form::make()->maxWidth(960)` changes it; `maxWidth(null)` removes the additional limit. Headers, tabs and footers keep their own width.

The same Form definition type is used by [Action parameters](actions.md#action-parameters) and [Account](account.md). Their context and persistence responsibilities differ: Action callbacks and custom Account Forms own their saves. Resource-dependent relation selectors and file uploads are not general-purpose parameters for those contexts.

An Edit Form may declare local [Actions](actions.md#choose-the-surface) with `actions()`. Create and Action parameter Forms do not accept Resource Action lists.
