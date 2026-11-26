<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan catatan opsi paket pada setiap rincian transaksi buku.
     */
    public function up(): void
    {
        Schema::table('checkout_books', function (Blueprint $table) {
            $table->foreignId('subscription_package_id')
                ->nullable()
                ->after('book_id')
                ->constrained('subscription_packages')
                ->nullOnDelete();
        });
    }

    /**
     * Menghapus catatan opsi paket saat migrasi dibatalkan.
     */
    public function down(): void
    {
        Schema::table('checkout_books', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subscription_package_id');
        });
    }
};
