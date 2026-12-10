<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sport');
            $table->string('surface');
            $table->unsignedInteger('price_per_hour');
            $table->unsignedTinyInteger('open_hour')->default(8);
            $table->unsignedTinyInteger('close_hour')->default(23);
            $table->string('status')->default('aktif');
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courts');
    }
};