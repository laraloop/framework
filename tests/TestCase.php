<?php

namespace Laraloop\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Inertia\ServiceProvider;
use Laraloop\Http\HandleInertiaRequests;
use Laraloop\LaraloopServiceProvider;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\Fixtures\CommentResource;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\RelationResource;
use Laraloop\Tests\Fixtures\TestPanel;
use Laraloop\Tests\Fixtures\TestProvider;
use Laraloop\Tests\Fixtures\User;

abstract class TestCase extends \Orchestra\Testbench\TestCase
{
    protected function getPackageProviders($app): array
    {
        return [ServiceProvider::class, LaraloopServiceProvider::class, TestProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        TestPanel::$queryCalls = 0;
        ActionResource::$standalone = ActionResource::$rows = ActionResource::$bulk = ActionResource::$detail = ActionResource::$edit = [];
        ActionResource::$editFactory = null;
        RelationResource::$definitions = null;
        RelationResource::$detailCalls = 0;
        RelationResource::$relationCalls = 0;
        CommentResource::$tableCalls = 0;
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $app['config']->set('session.driver', 'array');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('auth.providers.users.model', User::class);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('parent_title');
            $table->integer('tenant');
            $table->string('body');
            $table->boolean('approved')->default(true);
        });
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('title');
            $table->string('status')->default('draft');
            $table->date('published_on')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('creation_note')->nullable();
            $table->timestamps();
        });
    }

    protected function user(array $attributes = []): User
    {
        return new User(['id' => 1, ...$attributes]);
    }

    protected function record(array $attributes = []): Post
    {
        return Post::create(['user_id' => 1, 'title' => 'First post', ...$attributes]);
    }

    protected function page(string $url, array $headers = []): TestResponse
    {
        $request = Request::create($url);
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));

        return $this->get($url, ['X-Inertia' => 'true', 'X-Inertia-Version' => (new HandleInertiaRequests)->version($request), ...$headers]);
    }
}
