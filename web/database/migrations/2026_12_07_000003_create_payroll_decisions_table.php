<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_decisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('payroll_period_id')
                ->constrained('payroll_periods')
                ->restrictOnDelete();
            $table->string('keputusan', 20);
            $table->text('catatan')->nullable();
            $table->string('actor_id', 100);
            $table->string('actor_name', 150);
            $table->string('actor_role', 50);
            $table->string('request_id', 128)->index();
            $table->timestamps();

            $table->index(['payroll_period_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_decisions');
    }
};
