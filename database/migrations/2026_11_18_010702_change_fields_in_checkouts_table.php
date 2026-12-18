<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('checkouts', function (Blueprint $table) {
            $table->string('payment_method')->change();
            $table->string('status')->change();
        });

        // Di PostgreSQL, ENUM lama tersimpan sebagai CHECK constraint yang tidak ikut terhapus oleh change().
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE checkouts DROP CONSTRAINT IF EXISTS checkouts_payment_method_check');
            DB::statement('ALTER TABLE checkouts DROP CONSTRAINT IF EXISTS checkouts_status_check');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checkouts', function (Blueprint $table) {
            $table->enum('payment_method', ['Free', 'Virtual Account', 'QRIS'])->change();
            $table->enum('status', ['Pending', 'Done'])->change();
        });
    }
};
