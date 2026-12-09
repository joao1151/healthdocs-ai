<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('filename');
            $table->string('path')->nullable();          // removed once the file is processed
            $table->string('status', 20)->default('processing')->index();
            $table->text('error')->nullable();
            $table->unsignedInteger('pages')->nullable();
            $table->unsignedInteger('chunks_count')->default(0);
            $table->boolean('is_sample')->default(false);
            $table->string('source_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
