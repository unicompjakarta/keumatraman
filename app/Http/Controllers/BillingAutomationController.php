<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BillingAutomationController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->query('month', date('m'));
        $year = $request->query('year', date('Y'));

        return Inertia::render('Automation/Index', [
            'infakData' => $this->infakRows((int)$month, (int)$year),
            'filters' => [
                'month' => (int)$month,
                'year' => (int)$year,
            ]
        ]);
    }

    private function infakRows(int $month, int $year)
{
    return DB::table('bills')
        ->join('students', 'students.id', '=', 'bills.student_id')
        ->join('bill_items', 'bill_items.bill_id', '=', 'bills.id')
        ->join('products', 'products.id', '=', 'bill_items.product_id')
        ->where('bills.month', $month)
        ->where('bills.year', $year)
        ->where('bills.is_excluded', 0)
        ->whereRaw('LOWER(products.name) = ?', ['infak'])
        ->orderBy('students.name')
        ->select(
            'bills.id as bill_id',
            'students.name as student_name',
            'students.phone as student_phone',
            DB::raw('COALESCE(bill_items.subtotal, 0) as jumlah_infak'),
            DB::raw('COALESCE(bill_items.paid_amount, 0) as paid_amount'),
            // Set sementara nilai dummy null agar Vue tidak error saat membaca variabel
            DB::raw('NULL as tagihan_1'),
            DB::raw('NULL as tagihan_2'),
            DB::raw('NULL as tagihan_3')
        )
        ->get();
}


    // Fungsi Endpoint API untuk di-update balik oleh n8n setelah sukses kirim WA/Email
    public function updateNotificationStatus(Request $request)
    {
        $request->validate([
            'bill_id' => 'required',
            'tipe_tagihan' => 'required|in:tagihan_1,tagihan_2,tagihan_3',
            'status' => 'required' // contoh: berisi tanggal terkirim '2026-10-28 10:00:00'
        ]);

        // Simpan atau update status log pengiriman ke database
        DB::table('billing_automation_logs')->updateOrInsert(
            ['bill_id' => $request->bill_id],
            [$request->tipe_tagihan => $request->status, 'updated_at' => now()]
        );

        return response()->json(['message' => 'Status automation berhasil diperbarui']);
    }

    public function getUnpaidJson(Request $request)
{
    // Mengambil data bulan & tahun berjalan otomatis
    $bulanNow = date('m');
    $tahunNow = date('Y');

    $dataPenagihan = DB::table('bills')
        ->join('students', 'students.id', '=', 'bills.student_id')
        ->join('bill_items', 'bill_items.bill_id', '=', 'bills.id')
        ->join('products', 'products.id', '=', 'bill_items.product_id')
        ->where('bills.month', $bulanNow)
        ->where('bills.year', $tahunNow)
        ->where('bills.is_excluded', 0)
        ->where('bill_items.paid_amount', '<=', 0) // Hanya ambil yang belum bayar
        ->whereRaw('LOWER(products.name) = ?', ['infak'])
        ->select(
            'bills.id as bill_id',
            'students.name as student_name',
            'students.phone as student_phone',
            'bill_items.subtotal as jumlah_infak'
        )
        ->get();

    return response()->json($dataPenagihan);
}
}
