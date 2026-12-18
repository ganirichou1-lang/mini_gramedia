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
        Schema::table('checkout_books', function (Blueprint $table) {
            // Kolom ini sudah dibuat oleh migrasi 2026_11_05_000001; hanya ditambahkan bila belum ada.
            if (! Schema::hasColumn('checkout_books', 'subscription_package_id')) {
                $table->foreignId('subscription_package_id')->nullable()->constrained('subscription_packages')->onDelete('cascade');
            }
            $table->integer('price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checkout_books', function (Blueprint $table) {
            $table->dropForeignId('subscription_package_id');
            $table->dropColumn('subscription_package_id');
            $table->dropColumn('price');
        });
    }
};
