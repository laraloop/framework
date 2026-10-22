<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('can_access_panel')->default(false);
            $table->boolean('can_view_posts')->default(false);
            $table->boolean('can_manage_posts')->default(false);
        });
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('title', 200);
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->date('published_on')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['can_access_panel', 'can_view_posts', 'can_manage_posts']));
    }
};
