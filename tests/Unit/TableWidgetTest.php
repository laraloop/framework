<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Tables\Columns\BadgeColumn;
use Laraloop\Tables\Columns\DateColumn;
use Laraloop\Tables\Columns\ImageColumn;
use Laraloop\Tables\Columns\LinkColumn;
use Laraloop\Tables\Columns\NumberColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Columns\TimestampColumn;
use Laraloop\Tables\Table;
use Laraloop\Tests\DashboardTestCase;
use Laraloop\Tests\Fixtures\Comment;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\RelationPost;
use Laraloop\Widgets\TableWidget;

class TableWidgetTest extends DashboardTestCase
{
    public function test_readonly_presentations_reuse_table_widget_serialization(): void
    {
        $this->record(['title' => 'Presentation', 'status' => 'draft', 'quantity' => 1, 'created_at' => '2026-11-01 10:00:00']);
        $table = Table::make()->columns([
            LinkColumn::make('title')->url('/posts'),
            BadgeColumn::make('status')->options(['draft' => 'Draft']),
            ImageColumn::make('quantity')->src('/example.svg'),
            TimestampColumn::make('created_at'),
        ]);
        $data = $this->metric(TableWidget::make('presentations')->query(Post::query())->table($table));
        $this->assertSame(['link', 'badge', 'image', 'timestamp'], array_column($data['columns'], 'type'));
        $cells = $data['rows'][0]['cells'];
        $this->assertSame(['text' => 'Presentation', 'url' => '/posts'], $cells['title']);
        $this->assertSame('Draft', $cells['status']['text']);
        $this->assertSame('/example.svg', $cells['quantity']['src']);
        $this->assertSame('2026-11-01T10:00:00.000+00:00', $cells['created_at']['datetime']);
    }

    public function test_table_preserves_eloquent_limit_order_eager_loads_and_cells_without_pagination(): void
    {
        foreach ([['Older', 100, '2026-10-20'], ['Second', 2, '2026-10-31'], ['First', 5, '2026-10-30'], ['Third', 1, '2026-11-01']] as [$title, $quantity, $date]) {
            $this->record(['title' => $title, 'quantity' => $quantity, 'created_at' => $date.' 01:00:00']);
        }
        Comment::create(['slug' => 'one', 'parent_title' => 'First', 'tenant' => 1, 'body' => 'Body']);
        RelationPost::addGlobalScope('excluded', fn ($query) => $query->where('quantity', '<', 2));
        $query = RelationPost::withoutGlobalScope('excluded')->with('comments')->withCount('comments')->selectRaw('posts.*, quantity * 2 as doubled')->orderByDesc('quantity')->orderBy('id')->limit(2);
        $sql = $query->toSql();
        $bindings = $query->getBindings();
        $local = new class('comments') extends TextColumn
        {
            public function type(): string
            {
                return 'local:comments';
            }

            public function cellData(Model $record): array
            {
                if (! $record->relationLoaded('comments')) {
                    throw new \LogicException('Eager load lost.');
                }

                return ['count' => $record->comments_count, 'text' => $record->comments->pluck('body')->join(',')];
            }
        };
        $table = Table::make()->columns([TextColumn::make('title')->sortable()->width(240)->minWidth(120), NumberColumn::make('doubled'), DateColumn::make('created_at'), $local])->pagination(100, [100]);
        $widget = TableWidget::make('top')->query($query)->table($table)->periods([3])->link('All posts', fn () => '/metrics/posts');
        DB::flushQueryLog();
        DB::enableQueryLog();
        $data = $this->metric($widget);
        $this->assertCount(2, DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertSame(['First', 'Second'], array_column($data['rows'], 'key'));
        $this->assertSame('10', $data['rows'][0]['cells']['doubled']['text']);
        $this->assertSame(['count' => 1, 'text' => 'Body'], $data['rows'][0]['cells']['comments']);
        $this->assertSame([], $data['rows'][0]['actions']);
        $this->assertArrayNotHasKey('pagination', $data);
        $this->assertSame('local:comments', $data['columns'][3]['type']);
        $this->assertSame(240, $data['columns'][0]['width']);
        $this->assertSame(120, $data['columns'][0]['minWidth']);
        $this->assertArrayNotHasKey('width', $data['columns'][1]);
        $this->assertSame($sql, $query->toSql());
        $this->assertSame($bindings, $query->getBindings());
        $resource = $table->toData($query->get(), ['page' => 1, 'perPage' => 100, 'total' => 4])->toArray();
        $this->assertSame(['page' => 1, 'perPage' => 100, 'total' => 4, 'pageSizeOptions' => [100]], $resource['pagination']);
        $this->assertEquals($data['columns'], $resource['columns']);
        $widget->query(Post::query()->whereRaw('0=1'))->table(Table::make()->columns([TextColumn::make('title')]));
        $empty = $this->metric($widget);
        $this->assertSame([], $empty['rows']);
        $this->assertSame(['label' => 'All posts', 'url' => '/metrics/posts'], $empty['link']);
    }

    public function test_operational_table_configuration_is_rejected_before_query_or_action_callbacks(): void
    {
        $never = fn () => throw new \LogicException('Must not execute');
        foreach ([Table::make()->searchable(['title']), Table::make()->defaultSort('title'), Table::make()->rowAction('view'), Table::make()->rowActions([Action::make('run')->label($never)]), Table::make()->standaloneActions([Action::make('run')]), Table::make()->bulkActions([Action::make('run')])] as $table) {
            try {
                $this->metric(TableWidget::make('invalid')->query($never)->table($table));
                $this->fail('Expected incompatible Table.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $this->metric(TableWidget::make('missing'));
    }
}
