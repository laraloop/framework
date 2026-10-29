<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\Entry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\Text;
use Laraloop\Layouts\Card;
use Laraloop\Layouts\Grid;
use Laraloop\Layouts\Section;
use Laraloop\Tests\Fixtures\Post;
use PHPUnit\Framework\TestCase;

class DetailSchemaTest extends TestCase
{
    public function test_card_wraps_grid_without_an_implicit_section(): void
    {
        $schema = Detail::make()->schema([Card::make()->schema([Grid::make()->schema([TextEntry::make('title')])])])->toData(new Post(['title' => 'Card']))->schema;
        $this->assertSame('card', $schema[0]['kind']);
        $this->assertNull($schema[0]['label']);
        $this->assertSame('grid', $schema[0]['schema'][0]['kind']);
        $this->assertSame('Card', $schema[0]['schema'][0]['schema'][0]['content']->text);
        $this->expectExceptionMessage('Detail.schema[0].schema[0]');
        Detail::make()->schema([Card::make()->schema([Text::make('title')])])->toData(new Post);
    }

    public function test_mixed_schema_preserves_order_values_and_local_section_identity(): void
    {
        $local = new class('custom') extends Entry
        {
            public function type(): string
            {
                return 'local:entry';
            }

            public function content(Model $record): array
            {
                return ['value' => $record->title];
            }
        };
        $detail = Detail::make()->schema([
            TextEntry::make('title'),
            Grid::make()->columns(['minWidth' => 320, 'max' => 2])->schema([
                Section::make('left')->label('Content')->description('Description')->schema([
                    Section::make('shared')->schema([$local]),
                ]),
                Section::make('right')->schema([
                    Section::make('shared')->schema([TextEntry::make('status')]),
                ]),
            ]),
            Grid::make()->schema([]),
        ]);
        $a = $detail->toData(new Post(['title' => 'A', 'status' => 'draft']))->toArray();
        $b = $detail->toData(new Post(['title' => 'B']))->toArray();
        $this->assertSame(['entry', 'grid', 'grid'], array_column($a['schema'], 'kind'));
        $this->assertSame(['minWidth' => 320, 'max' => 2], $a['schema'][1]['columns']);
        $this->assertSame(1, $a['schema'][2]['columns']);
        $this->assertArrayNotHasKey('align', $a['schema'][1]);
        $this->assertArrayNotHasKey('align', $a['schema'][2]);
        $section = $a['schema'][1]['schema'][0];
        $this->assertSame('Content', $section['label']);
        $this->assertSame('Description', $section['description']);
        $this->assertSame('local:entry', $section['schema'][0]['schema'][0]['type']);
        $this->assertSame('A', $section['schema'][0]['schema'][0]['content']->value);
        $this->assertSame('B', $b['schema'][1]['schema'][0]['schema'][0]['schema'][0]['content']->value);
        $this->assertSame(['schema' => []], Detail::make()->schema([])->toData(new Post)->toArray());
        $this->assertSame(3, Grid::make()->columns(3)->getColumns());
    }

    public function test_grid_passes_only_explicit_options_and_validates_alignment(): void
    {
        foreach ([['minWidth' => 220.5], ['minWidth' => 220, 'repeat' => 'fit'], ['minWidth' => 220, 'max' => 3, 'repeat' => 'fill']] as $columns) {
            foreach (['start', 'center', 'end', 'stretch'] as $align) {
                $node = Detail::make()->schema([Grid::make()->columns($columns)->align($align)])->toData(new Post)->schema[0];
                $this->assertSame($columns, $node['columns']);
                $this->assertSame($align, $node['align']);
            }
        }
        $this->expectExceptionMessage('Grid.align');
        Grid::make()->align('baseline');
    }

    public function test_invalid_composition_reports_its_location(): void
    {
        $cases = [
            [['named' => TextEntry::make('title')], 'Detail.schema'],
            [[new \stdClass], 'Detail.schema[0]'],
            [[TextEntry::make('title'), Grid::make()->schema([TextEntry::make('title')])], 'Detail.schema[1].schema[0]'],
            [[Section::make(' ')], 'Detail.schema[0]'],
            [[Section::make('same'), Section::make('same')], 'Detail.schema[1]'],
            [[Grid::make()->schema(['named' => TextEntry::make('title')])], 'Detail.schema[0].schema'],
        ];
        foreach ($cases as [$schema, $path]) {
            try {
                Detail::make()->schema($schema)->toData(new Post);
                $this->fail('Invalid schema accepted.');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString($path, $error->getMessage());
            }
        }
        foreach ([0, -1, [], ['max' => 2], ['minWidth' => 220, 'max' => null], ['minWidth' => 220, 'repeat' => null], ['minWidth' => 0, 'max' => 2], ['minWidth' => '320', 'max' => 2], ['minWidth' => INF, 'max' => 2], ['minWidth' => 320, 'max' => 2.5], ['minWidth' => 320, 'max' => 0], ['minWidth' => 320, 'repeat' => 'auto'], ['minWidth' => 320, 'extra' => 2]] as $columns) {
            try {
                Grid::make()->columns($columns);
                $this->fail('Invalid columns accepted.');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('Grid.columns', $error->getMessage());
            }
        }
    }
}
