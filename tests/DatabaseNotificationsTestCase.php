<?php

namespace Laraloop\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laraloop\Tests\Fixtures\NotificationsProvider;

abstract class DatabaseNotificationsTestCase extends AuthenticationTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), NotificationsProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }
}
