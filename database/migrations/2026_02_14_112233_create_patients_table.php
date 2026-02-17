<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 50);
            $table->string('last_name', 100);
            $table->date('birth_date');
            $table->string('document', 14)
                ->unique();
            $table->string('phone', 15);
            $table->text('observations', 255)
                ->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->string('full_name')
                ->virtualAs('concat(first_name, \' \', last_name)');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
