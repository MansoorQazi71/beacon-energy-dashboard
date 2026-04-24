<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weather_data', function (Blueprint $table) {
            $table->id();
            $table->string('city');
            $table->string('country', 5)->nullable();
            $table->decimal('temperature', 8, 2);
            $table->decimal('feels_like', 8, 2);
            $table->decimal('temp_min', 8, 2);
            $table->decimal('temp_max', 8, 2);
            $table->unsignedSmallInteger('humidity');
            $table->unsignedInteger('pressure');
            $table->decimal('wind_speed', 8, 2)->default(0);
            $table->unsignedSmallInteger('wind_deg')->nullable();
            $table->string('weather_main');
            $table->string('weather_description');
            $table->string('weather_icon', 10)->nullable();
            $table->unsignedInteger('visibility')->nullable();
            $table->unsignedSmallInteger('clouds')->nullable();
            $table->decimal('lat', 10, 6)->nullable();
            $table->decimal('lon', 10, 6)->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['city', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weather_data');
    }
};
