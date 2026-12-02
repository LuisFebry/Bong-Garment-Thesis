<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('Riwayat_Stok_Barang_Jadi')) {
            return;
        }

        Schema::table('Riwayat_Stok_Barang_Jadi', function (Blueprint $table) {
            if (!Schema::hasColumn('Riwayat_Stok_Barang_Jadi', 'status_validasi')) {
                $table->string('status_validasi', 30)->default('Disetujui')->after('tgl_transaksi')->index();
            }
            if (!Schema::hasColumn('Riwayat_Stok_Barang_Jadi', 'id_user_validator')) {
                $table->unsignedBigInteger('id_user_validator')->nullable()->after('status_validasi')->index();
            }
            if (!Schema::hasColumn('Riwayat_Stok_Barang_Jadi', 'tgl_validasi')) {
                $table->dateTime('tgl_validasi')->nullable()->after('id_user_validator');
            }
        });

        DB::table('Riwayat_Stok_Barang_Jadi')
            ->whereNull('status_validasi')
            ->update(['status_validasi' => 'Disetujui']);
    }

    public function down(): void
    {
        if (!Schema::hasTable('Riwayat_Stok_Barang_Jadi')) {
            return;
        }

        Schema::table('Riwayat_Stok_Barang_Jadi', function (Blueprint $table) {
            if (Schema::hasColumn('Riwayat_Stok_Barang_Jadi', 'tgl_validasi')) {
                $table->dropColumn('tgl_validasi');
            }
            if (Schema::hasColumn('Riwayat_Stok_Barang_Jadi', 'id_user_validator')) {
                $table->dropColumn('id_user_validator');
            }
            if (Schema::hasColumn('Riwayat_Stok_Barang_Jadi', 'status_validasi')) {
                $table->dropColumn('status_validasi');
            }
        });
    }
};
