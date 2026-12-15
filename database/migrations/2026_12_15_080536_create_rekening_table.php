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
        Schema::create('rekenings', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_rekening', 20)->default('personal');
            $table->string('no_grup')->nullable();
            $table->string('bank');
            $table->string('nama_nasabah');
            $table->string('sub_agent')->nullable();
            $table->string('nomor_handphone')->nullable();
            $table->string('nomor_rekening');
            $table->string('nomor_kartu_atm')->nullable();
            $table->string('valid_thru', 7)->nullable();
            $table->string('jenis_kartu_atm')->nullable();
            $table->string('cabang_bank')->nullable();
            $table->string('alamat_email')->nullable();
            $table->text('password_email')->nullable();
            $table->string('username_mbanking')->nullable();
            $table->string('ibu_kandung')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rekenings');
    }
};
