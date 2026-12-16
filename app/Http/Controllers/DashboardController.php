<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Product;
use App\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use App\Models\PaymentMethod;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    private function isMobileRequest(Request $request): bool
    {
        $ua = (string) $request->header('User-Agent', '');

        // Common UA tokens for mobile devices
        return (bool) preg_match(
            '/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobile|Windows Phone/i',
            $ua
        );
    }



    public function index(Request $r)
{
    $month = (int) ($r->month ?? now()->month);
    $year  = (int) ($r->year  ?? now()->year);
    $q = trim((string) ($r->q ?? ''));
    $status = trim((string) ($r->status ?? ''));

    // 1. Ambil data siswa dengan filter pencarian nama
    $students = Student::with(['pic', 'subscriptions'])
        ->when($q !== '', function ($query) use ($q) {
            $query->where('name', 'like', '%' . $q . '%');
        })
        ->where('is_active', true)
        ->orderBy('id')
        ->get();

    $products = Product::all()->keyBy('name');

    // 2. Ambil data bills yang sudah ada di database untuk bulan & tahun tersebut (READ-ONLY)
    $existingBills = Bill::with([
            'student.pic',
            'items.product',
            'payments.paymentMethod',
            'payments.items.billItem.product',
        ])
        ->where('month', $month)
        ->where('year', $year)
        ->where('is_excluded', false)
        ->get()
        ->keyBy('student_id');

        // 2. Ambil ID siswa yang sudah di-exclude pada bulan & tahun ini agar tidak dimunculkan secara virtual
    $excludedStudentIds = Bill::where('month', $month)
    ->where('year', $year)
    ->where('is_excluded', true)
    ->pluck('student_id')
    ->toArray();

// 3. Filter $students agar mengecualikan siswa yang ada di $excludedStudentIds
$filteredStudents = $students->reject(function ($student) use ($excludedStudentIds) {
    return in_array($student->id, $excludedStudentIds);
});

    // 3. Mapping data siswa agar jika bill-nya belum ada di DB, ditampilkan secara virtual/default
    // tanpa melakukan INSERT ke database saat ganti filter.
    $bills = $filteredStudents->map(function ($student) use ($month, $year, $existingBills, $products) {
        if ($existingBills->has($student->id)) {
            return $existingBills->get($student->id);
        }

        // Jika belum ada di database (belum pernah dibayar/dibuat tagihannya untuk bulan ini),
        // kita tampilkan bentuk objek standarnya secara virtual di UI.
        $estimatedItems = [];
        $totalEstimatedAmount = 0;

        if ($student->infak > 0 && isset($products['infak'])) {
            $estimatedItems[] = (object) [
                'id' => null,
                'product_id' => $products['infak']->id,
                'product' => $products['infak'],
                'qty' => 1,
                'price' => $student->infak,
                'subtotal' => $student->infak,
                'paid_amount' => 0,
            ];
            $totalEstimatedAmount += $student->infak;
        }

        if ($student->media_active && isset($products['media'])) {
            $sub = $student->subscriptions->firstWhere('type', 'media');
            if ($sub) {
                $qty = $student->media_qty ?? 1;
                $price = $sub->price ?? 0;
                $subtotal = $qty * $price;
                $estimatedItems[] = (object) [
                    'id' => null,
                    'product_id' => $products['media']->id,
                    'product' => $products['media'],
                    'qty' => $qty,
                    'price' => $price,
                    'subtotal' => $subtotal,
                    'paid_amount' => 0,
                ];
                $totalEstimatedAmount += $subtotal;
            }
        }

        if ($student->tabloid_active && isset($products['tabloid'])) {
            $sub = $student->subscriptions->firstWhere('type', 'tabloid');
            if ($sub) {
                $qty = $student->tabloid_qty ?? 1;
                $price = $sub->price ?? 0;
                $subtotal = $qty * $price;
                $estimatedItems[] = (object) [
                    'id' => null,
                    'product_id' => $products['tabloid']->id,
                    'product' => $products['tabloid'],
                    'qty' => $qty,
                    'price' => $price,
                    'subtotal' => $subtotal,
                    'paid_amount' => 0,
                ];
                $totalEstimatedAmount += $subtotal;
            }
        }

        return (object) [
            'id' => null, // Belum ada di DB, akan di-create otomatis saat tombol bayar ditekan
            'student_id' => $student->id,
            'student' => $student,
            'month' => $month,
            'year' => $year,
            'total_amount' => $totalEstimatedAmount,
            'total_paid' => 0,
            'is_excluded' => false,
            'items' => collect($estimatedItems),
            'payments' => collect([]),
        ];
    })->values();

    // 4. Filter status di level collection jika ada pencarian status
    if (in_array($status, ['belum_bayar', 'partial', 'lunas'], true)) {
        $bills = $bills->filter(function ($bill) use ($status) {
            $totalAmount = $bill->total_amount ?? 0;
            $totalPaid = $bill->total_paid ?? 0;

            if ($status === 'belum_bayar') {
                return $totalPaid <= 0;
            } elseif ($status === 'lunas') {
                return $totalPaid >= $totalAmount && $totalAmount > 0;
            } else {
                return $totalPaid > 0 && $totalPaid < $totalAmount;
            }
        })->values();
    }

    $summaryBills = Bill::with(['student.pic', 'items.product'])
        ->where('month', $month)
        ->where('year', $year)
        ->where('is_excluded', false)
        ->get();



    $component = $this->isMobileRequest($r) ? 'Dashboardmobile' : 'Dashboard';

    return Inertia::render($component, [
        'bills'          => $bills,
        'summaryBills'   => $summaryBills,
        'students'       => Student::select('id', 'name')->get(),
        'picOptions'     => Student::select('id', 'name', 'phone')
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->orderBy('name')
            ->get()
            ->unique(fn($s) => mb_strtolower(trim($s->name)))
            ->values(),
        'paymentMethods' => PaymentMethod::select('id', 'name')->get(),
        'filter'         => compact('month', 'year', 'q', 'status')
    ]);
}

    //Endpoint Multi Payment
    public function studentBills(Student $student)
    {
        $bills = Bill::with([
            'items.product',
            'payments.paymentMethod',
            'payments.items.billItem.product',
        ])
            ->where('student_id', $student->id)
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        return response()->json([
            'student' => $student,
            'bills' => $bills,
        ]);
    }

    // public function excludeBill(Bill $bill)
    // {
    //     $bill->update(['is_excluded' => true]);

    //     return response()->json([
    //         'message' => 'Siswa berhasil dihapus dari daftar tagihan bulan ini.',
    //     ]);
    // }
    public function excludeBill(Bill $bill)
{
    // Nonaktifkan siswanya langsung
    $bill->student()->update(['is_active' => false]);

    // Atau set is_excluded di bill jika diperlukan, tapi menonaktifkan student lebih general
    $bill->update(['is_excluded' => true]);

    return response()->json([
        'message' => 'Siswa berhasil dinonaktifkan dari seluruh daftar tagihan.'
    ]);
}

    public function exportXls(Request $request): StreamedResponse
    {
        $month = (int) ($request->month ?? now()->month);
        $year = (int) ($request->year ?? now()->year);
        $q = trim((string) ($request->q ?? ''));
        $status = trim((string) ($request->status ?? ''));

        $query = Bill::with(['student.pic', 'items.product'])
            ->where('month', $month)
            ->where('year', $year)
            ->where('is_excluded', false)
            ->orderBy('student_id');

        if ($q !== '') {
            $query->whereHas('student', function ($qq) use ($q) {
                $qq->where('name', 'like', '%' . $q . '%');
            });
        }

        if (in_array($status, ['belum_bayar', 'partial', 'lunas'], true)) {
            if ($status === 'belum_bayar') {
                $query->where('total_paid', '<=', 0);
            } elseif ($status === 'lunas') {
                $query->whereColumn('total_paid', '>=', 'total_amount');
            } else {
                $query->where('total_paid', '>', 0)
                    ->whereColumn('total_paid', '<', 'total_amount');
            }
        }

        $bills = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Export');

        $headers = [
            'NO',
            'Bulan',
            'Nama',
            'Infak',
            'Status Bayar Infak',
            'Media',
            'Status Bayar Media',
            'Tabloid',
            'Status Bayar Tabloid',
            'PIC',
        ];

        $sheet->fromArray($headers, null, 'A1', true);
        $sheet->getStyle('A1:J1')->getFont()->setBold(true);
        $sheet->getStyle('A1:J1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE5E7EB');

        $row = 2;
        $no = 1;

        foreach ($bills as $bill) {
            $items = collect($bill->items ?? []);

            $getItemByName = function (string $name) use ($items) {
                return $items->first(function ($it) use ($name) {
                    return strtolower((string) ($it->product->name ?? '')) === strtolower($name);
                });
            };

            $infak = $getItemByName('infak');
            $media = $getItemByName('media');
            $tabloid = $getItemByName('tabloid');

            $statusItem = function ($item) {
                if (! $item) return 'Belum Ada';
                $subtotal = (float) ($item->subtotal ?? 0);
                $paid = (float) ($item->paid_amount ?? 0);
                if ($subtotal <= 0) return 'Belum Ada';
                if ($paid <= 0) return 'Belum Bayar';
                if ($paid >= $subtotal) return 'Lunas';
                return 'Partial';
            };

            $sheet->fromArray([
                $no++,
                sprintf('%02d/%d', $month, $year),
                $bill->student->name ?? '-',
                (float) ($infak->subtotal ?? 0),
                $statusItem($infak),
                (float) ($media->subtotal ?? 0),
                $statusItem($media),
                (float) ($tabloid->subtotal ?? 0),
                $statusItem($tabloid),
                $bill->student->pic->name ?? '-',
            ], null, 'A' . $row, true);

            $row++;
        }

        if ($row > 2) {
            $sheet->getStyle('D2:D' . ($row - 1))->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('F2:F' . ($row - 1))->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('H2:H' . ($row - 1))->getNumberFormat()->setFormatCode('#,##0');
        }

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = sprintf('export-dashboard-%02d-%d.xlsx', $month, $year);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }



// Pemicu tagihan bulanan
    public function generateMonthlyBills(Request $request)
    {
        $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year'  => ['required', 'integer'],
        ]);

        $month = (int) $request->month;
        $year  = (int) $request->year;

        $students = Student::with(['subscriptions'])->get();
        $products = Product::all()->keyBy('name');

        DB::beginTransaction();
        try {
            foreach ($students as $student) {
                $bill = Bill::firstOrCreate(
                    ['student_id' => $student->id, 'month' => $month, 'year' => $year],
                    ['total_amount' => 0, 'total_paid' => 0]
                );

                if ((bool) ($bill->is_excluded ?? false)) {
                    continue;
                }

                // Logika buat Infak
                if ($student->infak > 0) {
                    $product = $products['infak'];
                    BillItem::updateOrCreate(
                        ['bill_id' => $bill->id, 'product_id' => $product->id],
                        ['qty' => 1, 'price' => $student->infak, 'subtotal' => $student->infak]
                    );
                }

                // Logika buat Media
                if ($student->media_active) {
                    $product = $products['media'] ?? null;
                    $sub = $student->subscriptions->firstWhere('type', 'media');
                    if ($product && $sub) {
                        $qty = $student->media_qty ?? 1;
                        $price = $sub->price ?? 0;
                        BillItem::updateOrCreate(
                            ['bill_id' => $bill->id, 'product_id' => $product->id],
                            ['qty' => $qty, 'price' => $price, 'subtotal' => $qty * $price]
                        );
                    }
                }

                // Logika buat Tabloid
                if ($student->tabloid_active) {
                    $product = $products['tabloid'] ?? null;
                    $sub = $student->subscriptions->firstWhere('type', 'tabloid');
                    if ($product && $sub) {
                        $qty = $student->tabloid_qty ?? 1;
                        $price = $sub->price ?? 0;
                        BillItem::updateOrCreate(
                            ['bill_id' => $bill->id, 'product_id' => $product->id],
                            ['qty' => $qty, 'price' => $price, 'subtotal' => $qty * $price]
                        );
                    }
                }

                // Update total nilai tagihan
                $totalAmount = $bill->items()->sum('subtotal');
                $totalPaid = $bill->items()->sum('paid_amount');
                $bill->update([
                    'total_amount' => $totalAmount,
                    'total_paid'   => $totalPaid,
                ]);
            }

            DB::commit();
            return back()->with('success', "Tagihan periode {$month}-{$year} berhasil dibuat massal.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat tagihan: ' . $e->getMessage());
        }
    }

//     public function excludeVirtualBill(Request $request)
// {
//     $data = $request->validate([
//         'student_id' => ['required', 'exists:students,id'],
//         'month'      => ['required', 'integer', 'min:1', 'max:12'],
//         'year'       => ['required', 'integer', 'min:2020'],
//     ]);

//     $bill = Bill::firstOrCreate(
//         [
//             'student_id' => $data['student_id'],
//             'month'      => $data['month'],
//             'year'       => $data['year'],
//         ],
//         [
//             'total_amount' => 0,
//             'total_paid'   => 0,
//             'is_excluded'  => true,
//         ]
//     );

//     $bill->update(['is_excluded' => true]);

//     return response()->json([
//         'message' => 'Tagihan berhasil disembunyikan/dikeluarkan'
//     ]);
// }
public function excludeVirtualBill(Request $request)
{
    $data = $request->validate([
        'student_id' => ['required', 'exists:students,id'],
    ]);

    // Nonaktifkan siswa secara permanen/global sehingga tidak muncul di bulan mana pun
    Student::where('id', $data['student_id'])->update(['is_active' => false]);

    return response()->json([
        'message' => 'Siswa berhasil dinonaktifkan dari seluruh daftar tagihan.'
    ]);
}

}
