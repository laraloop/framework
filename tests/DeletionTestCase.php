<?php

namespace Laraloop\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laraloop\Tests\Fixtures\DeletionProvider;
use Laraloop\Tests\Fixtures\DeletionRecord;

abstract class DeletionTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), DeletionProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('posts', fn (Blueprint $table) => $table->softDeletes('removed_at'));
        $this->actingAs($this->user());
    }

    protected function deletionRecord(string $title, bool $trashed = false, array $attributes = []): DeletionRecord
    {
        return DeletionRecord::create(['user_id' => 1, 'title' => $title, 'removed_at' => $trashed ? now() : null, ...$attributes]);
    }

    protected function stateFilter(string $state): array
    {
        return ['field' => 'trashed', 'operator' => 'is', 'value' => ['type' => 'enum', 'value' => $state]];
    }

    protected function invocation(string $key, string $page = 'index'): array
    {
        return ['target' => ['kind' => 'record', 'recordKey' => $key], 'origin' => $page === 'index' ? ['page' => $page, 'query' => ['filters' => '[]', 'page' => 2, 'per_page' => 10, 'sort' => 'title']] : ['page' => $page]];
    }
}
