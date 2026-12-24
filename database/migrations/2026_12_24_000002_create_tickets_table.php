<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {

            $table->id();

            // Ticket information
            $table->string('ticket_no', 50)
                ->nullable()
                ->unique();

            $table->string('subject', 160);

            $table->text('description');

            $table->string('category', 80)
                ->index();

            $table->string('priority', 20)
                ->default('medium')
                ->index();

            $table->string('status', 30)
                ->default('new')
                ->index();

            // User who submitted the ticket
            $table->foreignId('requester_id')
                ->constrained('users')
                ->restrictOnDelete();

            // ICT officer assigned to the ticket
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // SLA and ticket lifecycle
            $table->timestamp('sla_due_at')
                ->nullable()
                ->index();

            $table->timestamp('first_response_at')
                ->nullable();

            $table->timestamp('resolved_at')
                ->nullable();

            $table->timestamp('closed_at')
                ->nullable();

            // Record tracking
            $table->timestamps();

            // Archive support
            $table->softDeletes();

            // Performance indexes
            $table->index(['status', 'priority']);

            $table->index([
                'assigned_to',
                'status',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
