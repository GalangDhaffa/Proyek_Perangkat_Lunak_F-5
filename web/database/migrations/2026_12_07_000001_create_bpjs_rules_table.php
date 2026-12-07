<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bpjs_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kode_program', 50)->unique();
            $table->string('nama_program', 120);
            $table->decimal('tarif_karyawan', 5, 2);
            $table->decimal('tarif_perusahaan', 5, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bpjs_rules');
    }
};
