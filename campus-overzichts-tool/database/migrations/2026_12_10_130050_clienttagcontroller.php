<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('client_tags')) {
            return;
        }

        Schema::create('client_tags', function (Blueprint $table) {
            $table->unsignedInteger('client_id');
            $table->unsignedInteger('tag_id')->index('idx_client_tags_tag');
            $table->primary(['client_id', 'tag_id']);

            $table->foreign('client_id', 'fk_client_tags_client')
                ->references('id')
                ->on('clients')
                ->cascadeOnDelete();
            $table->foreign('tag_id', 'fk_client_tags_tag')
                ->references('id')
                ->on('tags')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('assignments')) {
            Schema::dropIfExists('client_tags');
        }
    }
};
