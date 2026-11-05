<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laraloop\Actions\CreateAction;
use Laraloop\Relations\HasOne;
use Laraloop\Tests\TestCase;

abstract class HasOneTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), HasOneProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('lookup_comments', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('parent_title')->unique();
            $table->integer('tenant');
            $table->string('body');
            $table->boolean('approved')->default(true);
            $table->string('document')->nullable();
            $table->softDeletes();
        });
        $this->actingAs($this->user());
        $this->record(['title' => '0007', 'status' => 'published']);
        $this->record(['title' => 'other', 'status' => 'published']);
        HasOneParentResource::$definitions = [$this->definition()];
    }

    protected function definition(): HasOne
    {
        return HasOne::make('profile')->label('Profile')->resource(RelatedResource::class)
            ->query(fn ($q) => $q->where('body', '!=', 'filtered'))
            ->createAction(CreateAction::make()->primary());
    }

    protected function child(array $data = []): LookupComment
    {
        return LookupComment::create(['slug' => 'profile-route', 'parent_title' => '0007', 'body' => 'Biography', ...$data]);
    }

    protected function url(string $suffix = ''): string
    {
        return '/has-one/parents/0007/profile'.$suffix;
    }
}
