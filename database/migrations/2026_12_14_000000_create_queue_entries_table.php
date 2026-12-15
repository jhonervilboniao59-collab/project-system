<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            $table->date('queue_date')->index();
            $table->unsignedInteger('queue_number');
            $table->string('name', 100);
            $table->string('phone', 20)->nullable();
            $table->string('token', 40)->unique();
            $table->string('status', 20)->default('waiting')->index();
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            // Numbers restart every day, but never repeat within a day
            $table->unique(['queue_date', 'queue_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_entries');
    }
};
