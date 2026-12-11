<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contact_persons')) {
            return;
        }

        Schema::create('contact_persons', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('client_id')->nullable()->index('idx_contact_persons_client');
            $table->unsignedInteger('contractor_id')->nullable()->index('idx_contact_persons_contractor');
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('job_title', 100)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('client_id', 'fk_contact_persons_client')
                ->references('id')
                ->on('clients')
                ->cascadeOnDelete();
            $table->foreign('contractor_id', 'fk_contact_persons_contractor')
                ->references('id')
                ->on('contractors')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('assignments')) {
            Schema::dropIfExists('contact_persons');
        }
    }
};
