<?php

namespace Laraloop\Tests\Feature;

use InvalidArgumentException;
use Laraloop\Search\GlobalSearch;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\PostResource;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GlobalSearchConfigurationTest extends TestCase
{
    public function test_opt_in_defaults_and_description(): void
    {
        $this->assertNull(PostResource::make()->resource->globalSearch());
        $search = GlobalSearch::make()->searchable(['title', 'slug', 'title']);
        $this->assertSame(['title', 'slug'], $search->attributes());
        $this->assertSame(5, $search->candidateLimit());
        $post = new Post(['title' => 'Hello']);
        $this->assertNull($search->description($post));
        $search->limit(2)->descriptionUsing(fn (Post $record): ?string => $record->title);
        $this->assertSame(2, $search->candidateLimit());
        $this->assertSame('Hello', $search->description($post));
    }

    #[DataProvider('invalidDeclarations')]
    public function test_invalid_declarations_are_rejected(array $columns, int $limit): void
    {
        $this->expectException(InvalidArgumentException::class);
        GlobalSearch::make()->searchable($columns)->limit($limit);
    }

    public static function invalidDeclarations(): array
    {
        return [[[], 5], [['posts.title'], 5], [['author.name'], 5], [['title->en'], 5], [['title desc'], 5], [['1title'], 5], [[12], 5], [['title'], 0], [['title'], -1]];
    }

    public function test_missing_columns_are_rejected_before_querying(): void
    {
        $this->expectException(InvalidArgumentException::class);
        GlobalSearch::make()->attributes();
    }
}
