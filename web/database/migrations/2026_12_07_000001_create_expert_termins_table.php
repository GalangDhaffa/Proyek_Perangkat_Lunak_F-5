<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expert_termins', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kode_termin')->unique();
            $table->foreignUuid('payroll_period_id')
                ->nullable()
                ->constrained('payroll_periods')
                ->nullOnDelete();
            $table->string('expert_id', 64);
            $table->string('nama_tenaga_ahli');
            $table->string('peran');
            $table->string('nomor_kontrak');
            $table->string('project_id', 100);
            $table->string('nama_proyek');
            $table->string('nama_termin');
            $table->text('deliverable');
            $table->decimal('nominal', 15, 2);
            $table->date('tanggal_jatuh_tempo');
            $table->date('tanggal_bayar')->nullable();
            $table->string('status', 50)->default('Draf');
            $table->text('catatan_verifikasi')->nullable();
            $table->string('verified_by', 100)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->string('paid_by', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['payroll_period_id', 'status']);
            $table->index(['expert_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expert_termins');
    }
};
