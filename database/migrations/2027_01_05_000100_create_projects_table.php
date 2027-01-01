<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('tag', 60);
            $table->string('location')->nullable();
            $table->string('duration', 80)->nullable();
            $table->string('image');
            $table->text('quote')->nullable();
            $table->string('client')->nullable();
            $table->boolean('consent')->default(false);
            $table->boolean('is_sample')->default(false);
            $table->string('status', 20)->default('Sembunyi');
            $table->unsignedInteger('sort')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
