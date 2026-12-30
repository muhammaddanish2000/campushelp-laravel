<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sla_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('closed_on')->unique();
            $table->string('name', 100);
            $table->boolean('replacement')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sla_holidays');
    }
};
