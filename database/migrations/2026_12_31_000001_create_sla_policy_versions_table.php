<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sla_policy_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('base_version')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 200);
            $table->json('targets');
            $table->timestamp('created_at');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedTinyInteger('sla_warning_percent')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('sla_warning_percent');
        });
        Schema::dropIfExists('sla_policy_versions');
    }
};
