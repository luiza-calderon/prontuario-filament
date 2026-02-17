<?php

use App\Enums\AppointmentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->time('time');
            $table->text('observations')
                ->nullable();
            $table->enum('status', AppointmentStatus::cases())
                ->default(AppointmentStatus::PENDING);
            $table->foreignId('patient_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('rescheduled_from')
                ->default(null)
                ->nullable()
                ->constrained('appointments')
                ->nullOnDelete();
            $table->timestamps();
            $table->dateTime('finished_at')
                ->nullable();
            $table->dateTime('canceled_at')
                ->nullable();
            $table->dateTime('rescheduled_at')
                ->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
