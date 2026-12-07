<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bpjs_rule_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('bpjs_rule_id')
                ->constrained('bpjs_rules')
                ->restrictOnDelete();
            $table->decimal('tarif_karyawan_lama', 5, 2);
            $table->decimal('tarif_perusahaan_lama', 5, 2);
            $table->decimal('tarif_karyawan_baru', 5, 2);
            $table->decimal('tarif_perusahaan_baru', 5, 2);
            $table->string('diubah_oleh', 100);
            $table->string('request_id', 128)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bpjs_rule_histories');
    }
};
