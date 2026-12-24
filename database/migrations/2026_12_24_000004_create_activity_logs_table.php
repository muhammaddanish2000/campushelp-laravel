<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {

            $table->id();

            // User responsible for the activity
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Related ICT ticket
            $table->foreignId('ticket_id')
                ->nullable()
                ->constrained('tickets')
                ->restrictOnDelete();

            // Activity information
            $table->string('action', 100)
                ->index();

            $table->json('metadata')
                ->nullable();

            // Audit timestamp
            $table->timestamp('created_at')
                ->useCurrent()
                ->index();

            // Performance index
            $table->index([
                'ticket_id',
                'created_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
