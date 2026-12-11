<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contractor_tags')) {
            return;
        }

        Schema::create('contractor_tags', function (Blueprint $table) {
            $table->unsignedInteger('contractor_id');
            $table->unsignedInteger('tag_id')->index('idx_contractor_tags_tag');
            $table->primary(['contractor_id', 'tag_id']);

            $table->foreign('contractor_id', 'fk_contractor_tags_contractor')
                ->references('id')
                ->on('contractors')
                ->cascadeOnDelete();
            $table->foreign('tag_id', 'fk_contractor_tags_tag')
                ->references('id')
                ->on('tags')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('assignments')) {
            Schema::dropIfExists('contractor_tags');
        }
    }
};
