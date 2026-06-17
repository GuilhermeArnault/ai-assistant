<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('document_chunks', function (Blueprint $table) {
            if (!Schema::hasColumn('document_chunks', 'content')) {
                $table->text('content')->after('id');
            }
        });
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector;');
        DB::statement('ALTER TABLE document_chunks DROP COLUMN IF EXISTS embeddings;');
        DB::statement('ALTER TABLE document_chunks ADD COLUMN embeddings vector(768);');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('document_chunks', function (Blueprint $table) {
            $table->dropColumn('content');
        });
        DB::statement('ALTER TABLE document_chunks DROP COLUMN IF EXISTS embeddings;');
    }
};
