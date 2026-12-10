<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->date('play_date');
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('end_hour');
            $table->unsignedInteger('total_price');
            $table->string('status')->default('menunggu_bayar');
            $table->dateTime('expires_at')->nullable();
            $table->string('payment_proof')->nullable();
            $table->string('admin_note')->nullable();
            $table->timestamps();

            $table->index(['court_id', 'play_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};