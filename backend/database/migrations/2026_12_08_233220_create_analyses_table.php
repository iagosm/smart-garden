<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_id')->nullable()->constrained()->nullOnDelete();
            $table->json('plant_snapshot');
            $table->json('environment');
            $table->string('status', 20);
            $table->json('violations');
            $table->string('processing_status', 30);
            $table->text('diagnosis')->nullable();
            $table->json('recommendations');
            $table->json('llm_meta')->nullable();
            $table->timestamps();
            $table->index(['plant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analyses');
    }
};
