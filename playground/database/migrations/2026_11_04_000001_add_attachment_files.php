<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', function (Blueprint $table): void {
            $table->string('document')->nullable();
            $table->string('document_name')->nullable();
            $table->unsignedBigInteger('document_size')->nullable();
            $table->string('document_extension')->nullable();
            $table->json('cover')->nullable();
            $table->json('tags')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attachments', fn (Blueprint $table) => $table->dropColumn(['document', 'document_name', 'document_size', 'document_extension', 'cover', 'tags']));
    }
};
