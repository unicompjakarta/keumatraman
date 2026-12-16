<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
{
    // Kita matikan sementara pengecekan agar di lokal bisa skip tanpa eror dbal
    if (app()->environment('production')) {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('bills', function (Blueprint $table) {
                $table->decimal('total_amount', 15, 2)->default(0)->change();
                $table->decimal('total_paid', 15, 2)->default(0)->change();
            });
        }
    }
}

public function down(): void
{
    if (app()->environment('production')) {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('bills', function (Blueprint $table) {
                $table->decimal('total_amount', 12, 2)->default(0)->change();
                $table->decimal('total_paid', 12, 2)->default(0)->change();
            });
        }
    }
}

};
