<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('species');
            $table->decimal('temperature_min', 5, 1);
            $table->decimal('temperature_max', 5, 1);
            $table->decimal('humidity_min', 5, 1);
            $table->decimal('humidity_max', 5, 1);
            $table->string('luminosity', 20);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plants');
    }
};
