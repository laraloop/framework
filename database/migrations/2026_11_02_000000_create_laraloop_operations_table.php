<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laraloop_operations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('panel_key');
            $table->string('actor_type');
            $table->string('actor_id');
            $table->string('guard');
            $table->string('locale');
            $table->string('resource_key');
            $table->string('action_group');
            $table->string('action_key');
            $table->string('title');
            $table->string('status');
            $table->json('result')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['panel_key', 'actor_type', 'actor_id'], 'laraloop_operations_owner');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laraloop_operations');
    }
};
