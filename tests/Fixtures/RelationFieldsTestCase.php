<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Laraloop\Forms\FormContext;
use Laraloop\Panels\PanelRegistry;

abstract class RelationFieldsTestCase extends UploadTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), RelationFieldsProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('tags'));
        Schema::table('posts', fn (Blueprint $t) => $t->string('author_code')->nullable());
        Schema::create('relation_tags', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('slug')->unique();
            $t->string('name');
            $t->string('description')->nullable();
            $t->integer('tenant')->default(1);
            $t->boolean('active')->default(true);
            $t->boolean('linkable')->default(true);
        });
        foreach (['relation_post_tag', 'relation_post_other_tag'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->foreignId('post_id')->constrained('posts');
                $t->string('tag_code');
                $t->foreign('tag_code')->references('code')->on('relation_tags');
                $t->string('note')->nullable();
                $t->timestamps();
                $t->unique(['post_id', 'tag_code']);
            });
        }
    }

    protected function tag(string $code, array $attributes = []): RelationTag
    {
        return RelationTag::create(['code' => $code, 'slug' => 'route-'.$code, 'name' => 'Name '.$code, 'description' => 'Description '.$code, ...$attributes]);
    }

    protected function source(array $attributes = []): RelationFieldPost
    {
        return RelationFieldPost::create(['user_id' => 1, 'title' => 'Original', ...$attributes]);
    }

    protected function context(?RelationFieldPost $record = null): FormContext
    {
        $panels = app(PanelRegistry::class);
        $request = Request::create('/relations/posts');
        $request->setUserResolver(fn () => auth()->user());

        return new FormContext($record?->exists ? 'edit' : 'create', $record ?? new RelationFieldPost, $request, $panels->get('tests:relation-fields'), $panels->resolveResource('tests:relation-fields', RelationFieldResource::class));
    }
}
