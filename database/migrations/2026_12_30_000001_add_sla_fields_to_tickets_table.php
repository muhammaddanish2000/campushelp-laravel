<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('first_response_due_at')->nullable()->index();
            $table->timestamp('first_response_breached_at')->nullable();
            $table->timestamp('resolution_breached_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['first_response_due_at']);

            $table->dropColumn([
                'first_response_due_at',
                'first_response_breached_at',
                'resolution_breached_at',
            ]);
        });
    }
};
