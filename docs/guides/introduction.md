# Introduction

Laraloop turns PHP definitions into an admin interface for your Laravel application. Keep your Eloquent models, validation and authorization on the server; Astryx provides the React interface.

## Panels and Resources

A **Panel** groups the pages of an admin area. A **Resource** connects an Eloquent model to its table, form and detail view. You define each surface independently, using the components it needs.

| Surface | PHP components      | Result                           |
| ------- | ------------------- | -------------------------------- |
| Table   | Columns and Actions | Browse records and open commands |
| Form    | Fields              | Create or edit a record          |
| Detail  | Entries             | Read a record                    |

For example, add this method to a Resource for a model with a `title` string column. The title Field becomes an input with server-side validation:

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

The same model attribute can appear as a sortable column in the table and a text entry in the detail view. Fields do not automatically become columns: each surface has its own purpose.

## Your application stays in control

Laravel owns authentication, policies and persistence. Laraloop checks Panel access and Resource permissions before serving a page or running a command. Your model rules and business logic remain in your application.

Start with [Installation](installation.md), then build a [Post Resource](quick-start.md). You will get a working path to browse, create, view and edit posts.

## Explore the components

[Panels](panels.md) group [Resources](resources.md), navigation and access. Build write screens with [Forms](forms.md) and [Fields](fields.md), lists with [Tables](tables.md) and [Filters](filters.md), and read screens with [Details](details.md) and [Entries](entries.md).

Use [Related Resources](related-resources.md) for parent–child workflows, [Actions](actions.md) for commands, and [Dashboards](dashboards.md) with [Widgets](widgets.md) for summaries. [Notifications](notifications.md) provide immediate feedback or an inbox.

Customize [language](localization.md), [icons](icons.md) and [component renderers](extensions.md) through the public PHP and React contracts. Each guide identifies the storage, registration and permission prerequisites for its examples.
