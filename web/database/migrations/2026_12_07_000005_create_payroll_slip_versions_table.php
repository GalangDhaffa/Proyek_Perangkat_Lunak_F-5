<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_slip_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('payroll_slip_id')
                ->constrained('payroll_slips')
                ->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('status', 20)->default('Aktif');
            $table->json('snapshot_json');
            $table->text('alasan_koreksi')->nullable();
            $table->timestamps();

            $table->unique(['payroll_slip_id', 'version']);
            $table->index(['payroll_slip_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_slip_versions');
    }
};
