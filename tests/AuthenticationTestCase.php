<?php

namespace Laraloop\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laraloop\Tests\Fixtures\AuthenticationProvider;
use Laraloop\Tests\Fixtures\AuthenticationUser;

abstract class AuthenticationTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), AuthenticationProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('app.url', 'http://localhost');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('auth.providers.users.model', AuthenticationUser::class);
        $app['config']->set('auth.guards.panel', ['driver' => 'session', 'provider' => 'users']);
        $app['config']->set('auth.passwords.members', ['provider' => 'users', 'table' => 'password_reset_tokens', 'expire' => 15, 'throttle' => 60]);
        AuthenticationUser::$rejectSave = false;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    protected function member(): AuthenticationUser
    {
        return AuthenticationUser::create(['email' => 'editor@example.test', 'password' => Hash::make('password'), 'remember_token' => 'old-token']);
    }
}
