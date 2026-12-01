<?php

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
        Schema::create('payroll_audit_logs', function (Blueprint $table) {
            $table->bigIncrements('sequence');
            $table->uuid('event_id')->unique();
            $table->text('occurred_at');
            $table->string('actor_id', 100);
            $table->string('actor_name', 150);
            $table->string('actor_role', 50);
            $table->string('action', 100);
            $table->string('object_type', 100);
            $table->string('object_id', 191);
            $table->json('object_context')->nullable();
            $table->json('before')->nullable();
            $table->json('after');
            $table->string('result', 30);
            $table->string('request_id', 128)->index();
            $table->index(['object_type', 'object_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_audit_logs');
    }
};
