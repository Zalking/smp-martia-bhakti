<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispositions', function (Blueprint $table) {
            $table->string('no_surat')->nullable()->after('title');
            $table->string('no_agenda')->nullable()->after('no_surat');
            $table->text('perihal')->nullable()->after('description');
            $table->string('kepada')->nullable()->after('perihal');
            $table->unsignedInteger('jumlah_lampiran')->default(0)->after('kepada');
            $table->string('jenis_surat')->nullable()->after('jumlah_lampiran');
            $table->string('klasifikasi_surat')->nullable()->after('jenis_surat');
            $table->string('sifat_surat')->nullable()->after('klasifikasi_surat');
            $table->date('tanggal_surat')->nullable()->after('sifat_surat');
            $table->date('tanggal_batas_baca')->nullable()->after('tanggal_surat');
            $table->string('pejabat_penandatangan')->nullable()->after('tanggal_batas_baca');
            $table->string('asal_surat')->nullable()->after('pejabat_penandatangan');
            $table->date('tanggal_undangan')->nullable()->after('asal_surat');
            $table->time('waktu_undangan')->nullable()->after('tanggal_undangan');
            $table->string('lokasi_undangan')->nullable()->after('waktu_undangan');
        });
    }

    public function down(): void
    {
        Schema::table('dispositions', function (Blueprint $table) {
            $table->dropColumn([
                'no_surat',
                'no_agenda',
                'perihal',
                'kepada',
                'jumlah_lampiran',
                'jenis_surat',
                'klasifikasi_surat',
                'sifat_surat',
                'tanggal_surat',
                'tanggal_batas_baca',
                'pejabat_penandatangan',
                'asal_surat',
                'tanggal_undangan',
                'waktu_undangan',
                'lokasi_undangan',
            ]);
        });
    }
};

