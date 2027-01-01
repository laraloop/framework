# Fields

Fields define the inputs in a Form and how their values are validated and assigned on the server. Choose a Field for the value you want to edit; configure Columns and Entries separately for reading that value.

## Define a Field

In `app/Laraloop/PostResource.php` from [Defining Resources](resources.md#define-a-resource), the `form()` method returns a schema of Fields:

```php
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;

public function form(FormContext $context): Form
{
    return Form::make()->schema([
        Text::make('title')
            ->label('Title')
            ->description('Use a short, descriptive title.')
            ->rules(['required', 'max:200']),
    ]);
}
```

The name passed to `make()` is the model attribute, not the label. Names must be flat attributes such as `title` or `is_featured`, and unique within the Form. Dotted paths such as `author.name` are not supported. Without `label()`, the attribute name is shown as-is.

The examples below show individual Field declarations. Put their imports at the top of the Resource file and add the Field expressions to this schema array, replacing their final semicolons with commas between entries. Add the matching database columns before using them; a Field does not change your table schema. The Password example uses a User Resource instead.

### Labels and help

Use `description()` for instructions displayed with a Field. Compatible controls also support `labelTooltip()` for a short explanation beside the label:

```php
use Laraloop\Forms\Fields\Text;

Text::make('title')
    ->label('Title')
    ->labelTooltip('The title used to identify this post.')
    ->rules(['required', 'max:200']);
```

Checkbox and CheckboxList support descriptions but do not display label tooltips.

### Validation and values

Each Field supplies its structural rules, such as a string, boolean or list of option codes. Add application requirements with `rules([...])`; use `required` or `nullable` to express whether the value may be empty. A later `rules()` call replaces the application rules from the earlier call.

Laraloop validates on the server, fills participating attributes through Eloquent, then saves the record. Your model's casts and mutators still apply. With Laravel's standard request middleware, empty text input becomes null; use a nullable column and `nullable` for optional text. A rejected submission keeps the user's input and displays the validation errors.

For rule syntax and conditional validation, see [Laravel validation](https://laravel.com/framework/docs/13.x/validation).

## Text and Textarea

Use `Text` for a single line and `Textarea` for multiline content. The title uses the existing `string('title', 200)` column; add a nullable text column named `excerpt` for the second Field:

```php
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Fields\Textarea;

Text::make('title')
    ->label('Title')
    ->rules(['required', 'max:200']);

Textarea::make('excerpt')
    ->label('Excerpt')
    ->rows(4)
    ->rules(['nullable', 'max:2000']);
```

`rows()` controls the initial height and accepts a positive integer; the default is three. Textarea preserves line breaks. Both controls display an initial null as empty text. Validation rules such as `max:2000` are enforced on the server; they do not become a browser character limit.

## Number

Use `Number` for numeric values. Add a nullable integer column named `reading_minutes` for this example:

```php
use Laraloop\Forms\Fields\Number;

Number::make('reading_minutes')
    ->label('Reading time in minutes')
    ->integer()
    ->min(1)
    ->max(120)
    ->rules(['nullable']);
```

The control edits a number or null. `integer()` requires a whole number; without it the Field accepts decimals. Zero is a value, and clearing a nullable Field saves null. `min()` and `max()` are inclusive server constraints; passing null removes that bound.

For a rating, add a nullable decimal column that can store values from 0 to 5 with one decimal place, then use:

```php
use Laraloop\Forms\Fields\Number;

Number::make('rating')
    ->label('Rating')
    ->min(0)
    ->max(5)
    ->step(0.5)
    ->rules(['nullable', 'multiple_of:0.5']);
```

`step()` sets the control's increment, not a validation rule. Here, `multiple_of:0.5` also enforces half-point ratings on the server. Omit that rule if values such as `1.3` should be accepted.

Number accepts finite numeric model values, including strings from an Eloquent decimal cast. Its editable range is −9007199254740991 to 9007199254740991 with ordinary floating-point precision. Use it for ordinary numbers, not arbitrary-precision decimal arithmetic. The PHP runtime requires `ext-intl`.

## Select

Use `Select` for one value from a fixed set. Add a string column named `status`; use a model default such as `draft` if new posts should start with a selection:

```php
use Laraloop\Forms\Fields\Select;

Select::make('status')
    ->label('Status')
    ->options([
        'draft' => 'Draft',
        'published' => 'Published',
    ])
    ->rules(['required']);
```

Option keys are the stored string codes; values are display labels. This Field stores `draft` or `published` and validates membership on the server. Keep stored values consistent with the configured codes. An optional Select needs both `nullable` in its rules and a nullable column.

## Checkbox

Use `Checkbox` for a boolean choice. Add a boolean column named `is_featured` with a false default and an Eloquent `boolean` cast:

```php
use Laraloop\Forms\Fields\Checkbox;

Checkbox::make('is_featured')
    ->label('Featured post')
    ->description('Highlight this post in the featured list.');
```

The value is true or false, and an initial null appears unchecked. The Field validates booleans; it does not require the box to be checked. For a choice that must be checked, add Laravel's `accepted` rule.

## MultiSelect and CheckboxList

Both Fields edit a list of choices. Use `MultiSelect` for a selector and `CheckboxList` to keep the choices visible. Add nullable JSON columns named `channels` and `audiences`, and give each an Eloquent `array` cast:

```php
use Laraloop\Forms\Fields\CheckboxList;
use Laraloop\Forms\Fields\MultiSelect;

MultiSelect::make('channels')
    ->label('Distribution channels')
    ->options([
        'web' => 'Website',
        'email' => 'Email newsletter',
        '0' => 'Other',
    ])
    ->rules(['max:3']);

CheckboxList::make('audiences')
    ->label('Audience')
    ->options([
        'readers' => 'Readers',
        'members' => 'Members',
    ]);
```

Values are ordered lists of distinct string codes, such as `['web', 'email']`. The string code `'0'` is valid. Integers, duplicate values and codes outside the options are rejected. `required`, `min` and `max` use Laravel's array semantics; for example, `min:1` requires at least one choice.

An initial null appears as an empty list. Clearing the selection saves `[]`; explicitly submitted null is accepted only with `nullable`. Missing or nonparticipating Fields do not overwrite the stored attribute. Keep existing JSON data consistent with the options: invalid stored lists raise an error instead of silently dropping values.

## Tokenizer

Use `Tokenizer` for a list of string tokens with local suggestions. Add a nullable JSON column named `keywords` with an Eloquent `array` cast:

```php
use Laraloop\Forms\Fields\Tokenizer;

Tokenizer::make('keywords')
    ->label('Keywords')
    ->options([
        'laravel' => 'Laravel',
        'tutorial' => 'Tutorial',
    ])
    ->hasCreate()
    ->description('Choose a suggestion or enter a new keyword.')
    ->rules(['max:8']);
```

Without `hasCreate()`, only the configured option codes are allowed. With it, the reader may also enter nonempty free text. Values remain ordered, distinct strings; configured labels do not replace their stored codes. Array casts and empty-value behavior are the same as [multiple choices](#multiselect-and-checkboxlist).

Suggestions are local. Creating a token adds a string to this attribute; it does not create a Tag model or perform a remote lookup. Use a relational Field when the selection represents Eloquent records.

## Model casts

Merge the casts needed by the Fields you chose into `app/Models/Post.php`. If using all the examples above, its method includes:

```php
protected function casts(): array
{
    return [
        'reading_minutes' => 'integer',
        'rating' => 'decimal:1',
        'is_featured' => 'boolean',
        'channels' => 'array',
        'audiences' => 'array',
        'keywords' => 'array',
    ];
}
```

Preserve any other casts your model already defines. The string and text attributes need no cast for these examples. See [Eloquent casting](https://laravel.com/framework/docs/13.x/eloquent-mutators#attribute-casting) for model-level configuration.

## Password

`Password` always starts empty and never sends the stored value to the browser. For a User Resource that creates login accounts, add this Field to its Form schema:

```php
use Laraloop\Forms\Fields\Password;

Password::make('password')
    ->label('Password')
    ->autocomplete('new-password')
    ->onlyOnCreate()
    ->rules(['required', 'min:12']);
```

The User model needs a password column and hashing on assignment, for example the `'password' => 'hashed'` entry in its `casts()` method. Preserve the rest of the account's required Fields and validation. Password masks input but does not hash it; Eloquent's cast handles storage in this example.

`new-password` is the default autocomplete value; `current-password` is also supported. The example participates only in Create, so editing a user does not submit an empty replacement password. `nullable` alone does not mean “keep the existing password”: a participating Field with an explicitly submitted null can assign null.

## Create and Edit

Fields participate in both operations by default. Use `onlyOnCreate()` or `onlyOnEdit()` for an attribute that belongs to one operation. For example, with a nullable text column named `editor_note`, add this to the Post Form schema:

```php
use Laraloop\Forms\Fields\Textarea;

Textarea::make('editor_note')
    ->label('Editor note')
    ->onlyOnEdit()
    ->rules(['nullable', 'max:1000']);
```

The Field is absent during Create, including from validation and assignment. Its omission does not erase a stored value. Operation-specific participation does not replace the [Resource's access rules](resources.md#access-policies-and-queries).

## More Field types

Use [Date, DateTime and Time](date-time-fields.md) for temporal values, [File and Image](file-uploads.md) for private uploads, and [BelongsTo and BelongsToMany](relation-fields.md) for Eloquent relationships. Their storage and permission requirements differ from the local choices above.

Compose these controls with [Forms and Validation](forms.md) and [Form Layouts](form-layouts.md).
