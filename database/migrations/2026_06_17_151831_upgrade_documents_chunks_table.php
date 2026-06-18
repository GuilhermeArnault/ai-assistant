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
            $table->dropColumn('user_id');
        });

        Schema::table('document_chunks', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->onDelete('cascade')
                ->after('id')
                ->constrained('users');            
        });


        Schema::table('document_chunks', function (Blueprint $table) {
            if(!Schema::hasColumn('document_chunks', 'document_id')) {
                $table->foreignId('document_id')->nullable()->constrained()->onDelete('cascade')->after('id');
            }
            if(!Schema::hasColumn('document_chunks', 'chunk_index')) {
                $table->integer('chunk_index')->default(0)->after('document_id');
            }
            if(!Schema::hasColumn('document_chunks', 'token_count')) {
                $table->integer('token_count')->nullable()->after('chunk_index');
            }
            if(!Schema::hasColumn('document_chunks', 'meta_data')) {
                $table->json('meta_data')->nullable()->after('token_count');
            }

            DB::statement(
                'CREATE INDEX IF NOT EXISTS document_chunks_embeddings_idx
                ON document_chunks
                USING hnsw (embeddings vector_cosine_ops)
            ');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS document_chunks_embeddings_idx;');
        Schema::table('document_chunks', function (Blueprint $table) {
            $table->dropColumn(['document_id', 'chunk_index', 'token_count', 'meta_data']);
        });

        Schema::table('document_chunks', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::table('document_chunks', function (Blueprint $table) {
            $table->string('user_id', 255)->nullable();
        });
    }
};
