<?php

use Carbon\Carbon;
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
        Schema::table('monthly_financial_reports', function (Blueprint $table) {
            $table->date('period_start')->nullable()->after('year');
            $table->date('period_end')->nullable()->after('period_start');
            $table->index(['branch_id', 'period_start', 'period_end'], 'mfr_branch_period_idx');
        });

        // Backfill data existing (misal: jika laporan bulan M tahun Y memakai rentang 21 (M-1) s/d 20 M)
        $reports = DB::table('monthly_financial_reports')
            ->whereNull('period_start')
            ->orWhereNull('period_end')
            ->get();

        foreach ($reports as $report) {
            $endDate = Carbon::createFromDate($report->year, $report->month, 20);
            $startDate = (clone $endDate)->subMonthNoOverflow()->day(21);

            DB::table('monthly_financial_reports')
                ->where('id', $report->id)
                ->update([
                    'period_start' => $startDate->toDateString(),
                    'period_end'   => $endDate->toDateString(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monthly_financial_reports', function (Blueprint $table) {
            $table->dropIndex('mfr_branch_period_idx');
            $table->dropColumn(['period_start', 'period_end']);
        });
    }
};
