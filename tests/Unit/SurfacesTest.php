<?php

namespace Laraloop\Tests\Unit;

use Laraloop\Actions\Action;
use Laraloop\Actions\EditAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BooleanEntry;
use Laraloop\Details\Entries\DateEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\Checkbox;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tables\Columns\BooleanColumn;
use Laraloop\Tables\Columns\DateColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\TestCase;

class SurfacesTest extends TestCase
{
    public function test_existing_column_and_entry_metadata_stays_unchanged(): void
    {
        $this->assertEquals(['key' => 'title', 'type' => 'text', 'label' => 'Title', 'props' => (object) [], 'sortable' => true], TextColumn::make('title')->label('Title')->sortable()->toData()->toArray());
        $this->assertEquals(['key' => 'title', 'type' => 'text', 'label' => 'Title', 'props' => (object) [], 'content' => (object) ['text' => 'Example']], TextEntry::make('title')->label('Title')->toData(new Post(['title' => 'Example']))->toArray());
    }

    public function test_row_action_references_declared_navigation_independently_of_records(): void
    {
        $table = Table::make()->rowAction('edit')->rowActions([EditAction::make()->panel()]);
        $this->assertSame('edit', $table->toData([], ['page' => 1, 'perPage' => 25, 'total' => 0])->toArray()['rowAction']);
        foreach ([[], [Action::make('edit')->action(fn () => null)], [Action::make('edit')->url('/')]] as $actions) {
            try {
                $table->rowActions($actions)->getRowActions();
                $this->fail('Invalid row action accepted');
            } catch (\InvalidArgumentException $error) {
                $this->assertStringContainsString('Table.rowAction [edit]', $error->getMessage());
            }
        }
    }

    public function test_action_groups_replace_independently_and_normalize_copies(): void
    {
        $shared = Action::make('run')->authorize('update')->action(fn () => null);
        $table = Table::make();
        $detail = Detail::make();
        $form = Form::make();
        $context = new FormContext('edit', new Post);
        $this->assertSame([], $table->getStandaloneActions());
        $this->assertSame([], $table->getRowActions());
        $this->assertSame([], $table->getBulkActions());
        $this->assertSame([], $detail->getActions());
        $this->assertSame([], $form->getActions($context));
        $table->standaloneActions([$shared])->rowActions([$shared])->bulkActions([$shared]);
        $detail->actions([$shared]);
        $form->actions([$shared]);
        $standalone = $table->getStandaloneActions()['run'];
        $bulk = $table->getBulkActions()['run'];
        $this->assertSame('standalone', $standalone->target());
        $this->assertSame('bulk', $bulk->target());
        $this->assertSame('record', $table->getRowActions()['run']->target());
        $this->assertSame('record', $detail->getActions()['run']->target());
        $this->assertSame('record', $form->getActions($context)['run']->target());
        $this->assertSame(['desktop' => 'inline', 'mobile' => 'menu'], $bulk->presentation()['placement']);
        foreach ([$standalone, $table->getRowActions()['run'], $detail->getActions()['run'], $form->getActions($context)['run']] as $action) {
            $this->assertSame(['desktop' => 'menu', 'mobile' => 'menu'], $action->presentation()['placement']);
        }
        $bulk->placement('menu', 'inline');
        $this->assertSame(['desktop' => 'inline', 'mobile' => 'menu'], $table->getBulkActions()['run']->presentation()['placement']);
        $this->assertNotSame($shared, $bulk);
        $bulk->label('Only this copy');
        $this->assertSame('run', $table->getBulkActions()['run']->labelText());
        $table->bulkActions([])->rowActions([]);
        $detail->actions([]);
        $form->actions([]);
        $this->assertSame([], $table->getBulkActions());
        $this->assertSame([], $table->getRowActions());
        $this->assertCount(1, $table->getStandaloneActions());
        $this->assertSame([], $detail->getActions());
        $this->assertSame([], $form->getActions($context));
    }

    public function test_pagination_configuration_preserves_options_and_rejects_invalid_definitions(): void
    {
        $table = Table::make();
        $this->assertSame(25, $table->getDefaultPerPage());
        $this->assertSame([10, 25, 50, 100], $table->getPageSizeOptions());
        $table->pagination(30, [60, 10, 30]);
        $this->assertSame(30, $table->getDefaultPerPage());
        $this->assertSame([60, 10, 30], $table->toData([], ['page' => 1, 'perPage' => 30, 'total' => 0])->toArray()['pagination']['pageSizeOptions']);
        foreach ([[0, [0]], [10, []], [10, [25]], [10, [10, 10]], [10, [10, -1]], [10, [10, '25']], [10, [10, 25.0]], [10, ['key' => 10]]] as [$default, $options]) {
            try {
                $table->pagination($default, $options);
                $this->fail('Invalid pagination accepted');
            } catch (\InvalidArgumentException $exception) {
                $this->assertStringContainsString('Pagination', $exception->getMessage());
            }
        }
    }

    public function test_columns_do_not_retain_record_and_date_has_separate_canonical_value(): void
    {
        $column = DateColumn::make('published_on')->formatUsing(fn ($value, $record) => $record->title);
        $a = new Post(['title' => 'Alpha', 'published_on' => '2026-10-22']);
        $b = new Post(['title' => 'Beta', 'published_on' => null]);
        $this->assertSame(['text' => 'Alpha', 'datetime' => '2026-10-22'], $column->cellData($a));
        $this->assertSame(['text' => 'Beta', 'datetime' => null], $column->cellData($b));
        $this->assertSame(['text' => 'Alpha', 'datetime' => '2026-10-22'], $column->cellData($a));
        $this->assertSame(['text' => null, 'datetime' => null], DateEntry::make('published_on')->toData($b)->content);
    }

    public function test_custom_text_formatter_precedes_default_conversion(): void
    {
        $record = new Post;
        $record->setAttribute('title', (object) ['label' => 'Structured title']);
        $formatter = fn ($value) => $value->label;
        $this->assertSame(['text' => 'Structured title'], TextColumn::make('title')->formatUsing($formatter)->cellData($record));
        $this->assertSame(['text' => 'Structured title'], TextEntry::make('title')->formatUsing($formatter)->toData($record)->content);
    }

    public function test_absence_is_not_false_and_dtos_do_not_expose_models_or_rules(): void
    {
        $record = new Post(['title' => null, 'is_featured' => null]);
        $this->assertSame(['text' => null], TextColumn::make('title')->cellData($record));
        $this->assertSame(['value' => null], BooleanColumn::make('is_featured')->cellData($record));
        $record->is_featured = false;
        $this->assertSame(['value' => false], BooleanEntry::make('is_featured')->toData($record)->content);
        $form = Form::make()->schema([Text::make('title')->rules(['nullable']), Checkbox::make('is_featured'), Date::make('published_on')->rules(['nullable'])]);
        $data = $form->toData(new FormContext('create', $record))->toArray();
        $this->assertSame('', $data['values']->title);
        $this->assertFalse($data['values']->is_featured);
        $this->assertNull($data['values']->published_on);
        $this->assertArrayNotHasKey('rules', $data['schema'][0]);
    }
}
