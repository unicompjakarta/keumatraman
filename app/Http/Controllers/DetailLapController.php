<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Pengajuan;
use App\Models\Pengeluaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\MonthlyFinancialReport;
use Illuminate\Support\Facades\Schema;

class DetailLapController extends Controller
{
    public function index(Request $request): Response
    {
        $payload = $this->buildDetailPayload($request);

        return Inertia::render('detail-lap/Index', $payload);
    }

    public function print(Request $request)
    {
        $payload = $this->buildDetailPayload($request);

        return view('reports.detail-lap', $payload);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $payload = $this->buildDetailPayload($request);
        $month = (int) $payload['filters']['month'];
        $year = (int) $payload['filters']['year'];
        $branchName = $payload['branch']?->name ?? 'cabang';

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setTitle('Detail Laporan')
            ->setSubject('Detail Laporan Infak, Pengeluaran, Pengajuan');

        $sheetInfak = $spreadsheet->getActiveSheet();
        $sheetInfak->setTitle('Infak');
        $sheetInfak->fromArray(['No', 'Nama', 'Jumlah Infak', 'Dibayar', 'Status'], null, 'A1', true);
        $sheetInfak->getStyle('A1:E1')->getFont()->setBold(true);

        $row = 2;
        $no = 1;
        $sheetInfak->setCellValue('A' . $row, 'SUDAH BAYAR');
        $sheetInfak->mergeCells('A' . $row . ':E' . $row);
        $sheetInfak->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        foreach ($payload['infakPaid'] as $item) {
            $sheetInfak->fromArray([
                $no++,
                $item['student_name'],
                (float) $item['jumlah_infak'],
                (float) $item['paid_amount'],
                'Sudah Bayar',
            ], null, 'A' . $row, true);
            $row++;
        }

        if (count($payload['infakPaid']) === 0) {
            $sheetInfak->setCellValue('A' . $row, 'Tidak ada data');
            $sheetInfak->mergeCells('A' . $row . ':E' . $row);
            $row++;
        }

        $sheetInfak->setCellValue('A' . $row, 'BELUM BAYAR');
        $sheetInfak->mergeCells('A' . $row . ':E' . $row);
        $sheetInfak->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        $no = 1;
        foreach ($payload['infakUnpaid'] as $item) {
            $sheetInfak->fromArray([
                $no++,
                $item['student_name'],
                (float) $item['jumlah_infak'],
                (float) $item['paid_amount'],
                'Belum Bayar',
            ], null, 'A' . $row, true);
            $row++;
        }

        if (count($payload['infakUnpaid']) === 0) {
            $sheetInfak->setCellValue('A' . $row, 'Tidak ada data');
            $sheetInfak->mergeCells('A' . $row . ':E' . $row);
            $row++;
        }

        $sheetInfak->setCellValue('A' . $row, 'Total Sudah Bayar');
        $sheetInfak->setCellValue('D' . $row, (float) $payload['totals']['infak_paid']);
        $row++;
        $sheetInfak->setCellValue('A' . $row, 'Total Belum Bayar');
        $sheetInfak->setCellValue('C' . $row, (float) $payload['totals']['infak_unpaid']);
        $sheetInfak->getStyle('C2:D' . $row)->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'E') as $col) {
            $sheetInfak->getColumnDimension($col)->setAutoSize(true);
        }

        $sheetExpense = $spreadsheet->createSheet();
        $sheetExpense->setTitle('Pengeluaran');
        $sheetExpense->fromArray(['No', 'Tanggal', 'Kategori', 'Keterangan', 'Jumlah'], null, 'A1', true);
        $sheetExpense->getStyle('A1:E1')->getFont()->setBold(true);
        $row = 2;
        foreach ($payload['pengeluaranList'] as $index => $item) {
            $sheetExpense->fromArray([
                $index + 1,
                $item['tanggal'] ?? '',
                $item['kategori'] ?? '',
                $item['keterangan'] ?? '',
                (float) ($item['jumlah'] ?? 0),
            ], null, 'A' . $row, true);
            $row++;
        }
        $sheetExpense->setCellValue('D' . $row, 'Total');
        $sheetExpense->setCellValue('E' . $row, (float) $payload['totals']['pengeluaran']);
        $sheetExpense->getStyle('D' . $row . ':E' . $row)->getFont()->setBold(true);
        $sheetExpense->getStyle('E2:E' . $row)->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'E') as $col) {
            $sheetExpense->getColumnDimension($col)->setAutoSize(true);
        }

        $sheetProposal = $spreadsheet->createSheet();
        $sheetProposal->setTitle('Pengajuan');
        $sheetProposal->fromArray(['No', 'Tanggal', 'Keperluan', 'Keterangan', 'Status', 'Jumlah'], null, 'A1', true);
        $sheetProposal->getStyle('A1:F1')->getFont()->setBold(true);
        $row = 2;
        foreach ($payload['pengajuanList'] as $index => $item) {
            $sheetProposal->fromArray([
                $index + 1,
                $item['tanggal'] ?? '',
                $item['keperluan'] ?? '',
                $item['keterangan'] ?? '',
                $item['status'] ?? '',
                (float) ($item['jumlah'] ?? 0),
            ], null, 'A' . $row, true);
            $row++;
        }
        $sheetProposal->setCellValue('E' . $row, 'Total');
        $sheetProposal->setCellValue('F' . $row, (float) $payload['totals']['pengajuan']);
        $sheetProposal->getStyle('E' . $row . ':F' . $row)->getFont()->setBold(true);
        $sheetProposal->getStyle('F2:F' . $row)->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'F') as $col) {
            $sheetProposal->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $filename = sprintf(
            'detail-laporan-%s-%02d-%d.xlsx',
            preg_replace('/[^a-zA-Z0-9\-_]+/', '-', (string) $branchName),
            $month,
            $year
        );

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // private function buildDetailPayload(Request $request): array
    // {
    //     $branches = Branch::orderBy('name')->get();
    //     $branchId = $request->integer('branch_id') ?: $branches->first()?->id;
    //     $month = (int) ($request->input('month') ?: $request->input('bulan') ?: now()->month);
    //     $year = (int) ($request->input('year') ?: $request->input('tahun') ?: now()->year);

    //     $branch = $branches->firstWhere('id', $branchId);

    //     $infakRows = $this->infakRows($month, $year);
    //     $infakPaid = $infakRows
    //         ->filter(fn ($row) => (float) $row->paid_amount > 0)
    //         ->values()
    //         ->map(fn ($row) => $this->mapInfakRow($row))
    //         ->all();
    //     $infakUnpaid = $infakRows
    //         ->filter(fn ($row) => (float) $row->paid_amount <= 0)
    //         ->values()
    //         ->map(fn ($row) => $this->mapInfakRow($row))
    //         ->all();

    //     $pengeluaranList = Pengeluaran::query()
    //         ->whereMonth('tanggal', $month)
    //         ->whereYear('tanggal', $year)
    //         ->orderBy('tanggal')
    //         ->orderBy('id')
    //         ->get()
    //         ->map(fn ($item) => [
    //             'id' => $item->id,
    //             'tanggal' => $item->tanggal
    //                 ? Carbon::parse($item->tanggal)->toDateString()
    //                 : null,
    //             'kategori' => $item->kategori,
    //             'keterangan' => $item->keterangan,
    //             'jumlah' => (float) $item->jumlah,
    //         ])
    //         ->all();

    //     $pengajuanList = Pengajuan::query()
    //         ->whereMonth('tanggal', $month)
    //         ->whereYear('tanggal', $year)
    //         ->orderBy('tanggal')
    //         ->orderBy('id')
    //         ->get()
    //         ->map(fn ($item) => [
    //             'id' => $item->id,
    //             'tanggal' => $item->tanggal
    //                 ? Carbon::parse($item->tanggal)->toDateString()
    //                 : null,
    //             'keperluan' => $item->keperluan,
    //             'keterangan' => $item->keterangan,
    //             'status' => $item->status,
    //             'jumlah' => (float) $item->jumlah,
    //         ])
    //         ->all();

    //     return [
    //         'branches' => $branches,
    //         'branch' => $branch,
    //         'filters' => [
    //             'branch_id' => $branchId,
    //             'month' => $month,
    //             'year' => $year,
    //         ],
    //         'infakPaid' => $infakPaid,
    //         'infakUnpaid' => $infakUnpaid,
    //         'pengeluaranList' => $pengeluaranList,
    //         'pengajuanList' => $pengajuanList,
    //         'totals' => [
    //             'infak_paid' => (float) collect($infakPaid)->sum('paid_amount'),
    //             'infak_unpaid' => (float) collect($infakUnpaid)->sum('jumlah_infak'),
    //             'pengeluaran' => (float) collect($pengeluaranList)->sum('jumlah'),
    //             'pengajuan' => (float) collect($pengajuanList)->sum('jumlah'),
    //         ],
    //     ];
    // } ini OKE




    private function resolvePeriodRange(
    ?string $startInput,
    ?string $endInput,
    ?int $month = null,
    ?int $year = null
): array {
    $startClean = $startInput ? trim($startInput) : null;
    $endClean   = $endInput ? trim($endInput) : null;

    if ($startClean && $endClean) {
        $start = Carbon::parse($startClean)->startOfDay();
        $end   = Carbon::parse($endClean)->endOfDay();

        if ($end->lt($start)) {
            $end = $start->copy()->endOfDay();
        }

        return [$start, $end];
    }

    if ($month && $year) {
        $end   = Carbon::createFromDate($year, $month, 20)->endOfDay();
        $start = $end->copy()->subMonthNoOverflow()->day(21)->startOfDay();
        return [$start, $end];
    }

    $today = Carbon::today();

    if ($today->day <= 20) {
        $end   = $today->copy()->day(20)->endOfDay();
        $start = $today->copy()->subMonthNoOverflow()->day(21)->startOfDay();
    } else {
        $start = $today->copy()->day(21)->startOfDay();
        $end   = $today->copy()->addMonthNoOverflow()->day(20)->endOfDay();
    }

    return [$start, $end];
}



//     private function buildDetailPayload(Request $request): array
// {
//     $branches = Branch::orderBy('name')->get();
//     $branchId = $request->integer('branch_id') ?: $branches->first()?->id;
//     $month = (int) ($request->input('month') ?: $request->input('bulan') ?: now()->month);
//     $year = (int) ($request->input('year') ?: $request->input('tahun') ?: now()->year);

//     $branch = $branches->firstWhere('id', $branchId);

//     $report = null;
//     if ($branchId) {
//         $report = MonthlyFinancialReport::query()
//             ->where('branch_id', $branchId)
//             ->where('month', $month)
//             ->where('year', $year)
//             ->first();
//     }

//     $periodStartInput = $request->input('period_start')
//         ?: ($report?->period_start ? Carbon::parse($report->period_start)->toDateString() : null);

//     $periodEndInput = $request->input('period_end')
//         ?: ($report?->period_end ? Carbon::parse($report->period_end)->toDateString() : null);

//     [$periodStart, $periodEnd] = $this->resolvePeriodRange(
//         $periodStartInput,
//         $periodEndInput,
//         $request->filled('month') || $request->filled('bulan') ? $month : null,
//         $request->filled('year') || $request->filled('tahun') ? $year : null
//     );

//     $startDate = $periodStart->copy()->startOfDay();
//     $endDate   = $periodEnd->copy()->endOfDay();
//     $startStr  = $periodStart->toDateString();
//     $endStr    = $periodEnd->toDateString();

//     $infakRows = $this->infakRows($month, $year);
//     $infakPaid = $infakRows
//         ->filter(fn ($row) => (float) $row->paid_amount > 0)
//         ->values()
//         ->map(fn ($row) => $this->mapInfakRow($row))
//         ->all();
//     $infakUnpaid = $infakRows
//         ->filter(fn ($row) => (float) $row->paid_amount <= 0)
//         ->values()
//         ->map(fn ($row) => $this->mapInfakRow($row))
//         ->all();

//     $pengeluaranList = Pengeluaran::query()
//         ->whereBetween('tanggal', [$startDate, $endDate])
//         ->orderBy('tanggal')
//         ->orderBy('id')
//         ->get()
//         ->map(fn ($item) => [
//             'id' => $item->id,
//             'tanggal' => $item->tanggal
//                 ? Carbon::parse($item->tanggal)->toDateString()
//                 : null,
//             'kategori' => $item->kategori,
//             'keterangan' => $item->keterangan,
//             'jumlah' => (float) $item->jumlah,
//         ])
//         ->all();

//     $pengajuanList = Pengajuan::query()
//         ->whereBetween('tanggal', [$startDate, $endDate])
//         ->orderBy('tanggal')
//         ->orderBy('id')
//         ->get()
//         ->map(fn ($item) => [
//             'id' => $item->id,
//             'tanggal' => $item->tanggal
//                 ? Carbon::parse($item->tanggal)->toDateString()
//                 : null,
//             'keperluan' => $item->keperluan,
//             'keterangan' => $item->keterangan,
//             'status' => $item->status,
//             'jumlah' => (float) $item->jumlah,
//         ])
//         ->all();

//     return [
//         'branches' => $branches,
//         'branch' => $branch,
//         'period_start' => $startStr,
//         'period_end' => $endStr,
//         'filters' => [
//             'branch_id' => $branchId,
//             'period_start' => $startStr,
//             'period_end' => $endStr,
//             'month' => $month,
//             'year' => $year,
//         ],
//         'infakPaid' => $infakPaid,
//         'infakUnpaid' => $infakUnpaid,
//         'pengeluaranList' => $pengeluaranList,
//         'pengajuanList' => $pengajuanList,
//         'totals' => [
//             'infak_paid' => (float) collect($infakPaid)->sum('paid_amount'),
//             'infak_unpaid' => (float) collect($infakUnpaid)->sum('jumlah_infak'),
//             'pengeluaran' => (float) collect($pengeluaranList)->sum('jumlah'),
//             'pengajuan' => (float) collect($pengajuanList)->sum('jumlah'),
//         ],
//     ];
// }

private function buildDetailPayload(Request $request): array
{
    $branches = Branch::orderBy('name')->get();
    $branchId = $request->integer('branch_id') ?: $branches->first()?->id;
    $branch = $branches->firstWhere('id', $branchId);

    $reqStart = $request->filled('period_start')
        ? $this->formatDateString($request->input('period_start'))
        : null;
    $reqEnd = $request->filled('period_end')
        ? $this->formatDateString($request->input('period_end'))
        : null;

    $reqMonth = $request->filled('month') || $request->filled('bulan')
        ? (int) ($request->input('month') ?: $request->input('bulan'))
        : null;
    $reqYear = $request->filled('year') || $request->filled('tahun')
        ? (int) ($request->input('year') ?: $request->input('tahun'))
        : null;

    [$initialStart, $initialEnd] = $this->resolvePeriodRange(
        $reqStart,
        $reqEnd,
        $reqMonth,
        $reqYear
    );

    $initialMonth = ($reqStart || $reqEnd)
        ? (int) $initialEnd->month
        : ($reqMonth ?: (int) $initialEnd->month);
    $initialYear = ($reqStart || $reqEnd)
        ? (int) $initialEnd->year
        : ($reqYear ?: (int) $initialEnd->year);

    $report = $branchId
        ? MonthlyFinancialReport::query()
            ->where('branch_id', $branchId)
            ->where('month', $initialMonth)
            ->where('year', $initialYear)
            ->first()
        : null;

    $periodStartInput = $reqStart ?: $this->formatDateString($report?->period_start);
    $periodEndInput   = $reqEnd ?: $this->formatDateString($report?->period_end);

    [$periodStart, $periodEnd] = $this->resolvePeriodRange(
        $periodStartInput,
        $periodEndInput,
        $initialMonth,
        $initialYear
    );

    // Kunci 1 laporan per cabang per bulan berpatokan pada bulan & tahun dari period_end
    $month = ($reqStart || $reqEnd || $report?->period_end)
        ? (int) $periodEnd->month
        : $initialMonth;
    $year = ($reqStart || $reqEnd || $report?->period_end)
        ? (int) $periodEnd->year
        : $initialYear;

    $startDate = $periodStart->copy()->startOfDay();
    $endDate   = $periodEnd->copy()->endOfDay();
    $startStr  = $periodStart->toDateString();
    $endStr    = $periodEnd->toDateString();

    $infakRows = $this->infakRows($month, $year);
    $infakPaid = $infakRows
        ->filter(fn ($row) => (float) $row->paid_amount > 0)
        ->values()
        ->map(fn ($row) => $this->mapInfakRow($row))
        ->all();

    $infakUnpaid = $infakRows
        ->filter(fn ($row) => (float) $row->paid_amount <= 0)
        ->values()
        ->map(fn ($row) => $this->mapInfakRow($row))
        ->all();

    $pengeluaranList = Pengeluaran::query()
        ->whereBetween('tanggal', [$startDate, $endDate])
        ->orderBy('tanggal')
        ->orderBy('id')
        ->get()
        ->map(fn ($item) => [
            'id'         => $item->id,
            'tanggal'    => $this->formatDateString($item->tanggal),
            'kategori'   => $item->kategori,
            'keterangan' => $item->keterangan,
            'jumlah'     => (float) $item->jumlah,
        ])
        ->all();

    // $pengajuanList = Pengajuan::query()
    //     ->whereBetween('tanggal', [$startDate, $endDate])
    //     ->orderBy('tanggal')
    //     ->orderBy('id')
    //     ->get()
    //     ->map(fn ($item) => [
    //         'id'         => $item->id,
    //         'tanggal'    => $this->formatDateString($item->tanggal),
    //         'keperluan'  => $item->keperluan,
    //         'keterangan' => $item->keterangan,
    //         'status'     => $item->status,
    //         'jumlah'     => (float) $item->jumlah,
    //     ])
    //     ->all();
    $pengajuanQuery = Pengajuan::query();

if (!empty($branchId) && Schema::hasColumn('pengajuans', 'branch_id')) {
    $pengajuanQuery->where(function ($q) use ($branchId) {
        $q->where('branch_id', $branchId)
            ->orWhereNull('branch_id');
    });
}

$pengajuanList = $pengajuanQuery
    ->orderByDesc('tanggal')
    ->orderByDesc('id')
    ->get()
    ->map(fn ($item) => [
        'id'         => $item->id,
        'tanggal'    => $this->formatDateString($item->tanggal),
        'keperluan'  => $item->keperluan,
        'keterangan' => $item->keterangan,
        'status'     => $item->status,
        'jumlah'     => (float) $item->jumlah,
    ])
    ->all();


        //Blok tunggakan
        $arrearsRows = DB::table('bill_items')
    ->join('bills', 'bills.id', '=', 'bill_items.bill_id')
    ->join('students', 'students.id', '=', 'bills.student_id')
    ->join('products', 'products.id', '=', 'bill_items.product_id')
    ->whereExists(function ($query) {
        $query->select(DB::raw(1))
            ->from('payments')
            ->whereColumn('payments.bill_id', 'bills.id');
    })
    ->where('bills.is_excluded', 0)
    ->where('students.is_active', 1)
    ->when($branchId, function ($query) use ($branchId) {
        if (Schema::hasColumn('students', 'branch_id')) {
            $query->where('students.branch_id', $branchId);
        } elseif (Schema::hasColumn('bills', 'branch_id')) {
            $query->where('bills.branch_id', $branchId);
        }
    })
    ->select(
        'students.id as student_id',
        'students.name as student_name',
        'bills.id as bill_id',
        'bills.month as bill_month',
        'bills.year as bill_year',
        DB::raw('LOWER(TRIM(products.name)) as product_key'),
        'products.name as product_name',
        DB::raw('COALESCE(bill_items.subtotal, 0) as subtotal'),
        DB::raw('COALESCE(bill_items.paid_amount, 0) as paid_amount')
    )
    ->orderBy('students.name')
    ->orderBy('bills.year')
    ->orderBy('bills.month')
    ->get();

$groupedArrears = [];

foreach ($arrearsRows as $row) {
    $sisa = max(0.0, (float) $row->subtotal - (float) $row->paid_amount);
    if ($sisa <= 0) {
        continue;
    }

    $sid = (int) $row->student_id;
    if (! isset($groupedArrears[$sid])) {
        $groupedArrears[$sid] = [
            'student_id'      => $sid,
            'name'            => (string) $row->student_name,
            'infak_sisa'      => 0.0,
            'media_sisa'      => 0.0,
            'tabloid_sisa'    => 0.0,
            'other_sisa'      => 0.0,
            'total_tunggakan' => 0.0,
            'months'          => [],
        ];
    }

    $key = match ($row->product_key) {
        'infak'   => 'infak_sisa',
        'media'   => 'media_sisa',
        'tabloid' => 'tabloid_sisa',
        default   => 'other_sisa',
    };

    $groupedArrears[$sid][$key] += $sisa;
    $groupedArrears[$sid]['total_tunggakan'] += $sisa;

    $monthKey = sprintf('%04d-%02d', (int) $row->bill_year, (int) $row->bill_month);
    if (! isset($groupedArrears[$sid]['months'][$monthKey])) {
        $groupedArrears[$sid]['months'][$monthKey] = [
            'year'         => (int) $row->bill_year,
            'month'        => (int) $row->bill_month,
            'label'        => $this->formatIndonesianMonth((int) $row->bill_month) . ' ' . (int) $row->bill_year,
            'infak_sisa'   => 0.0,
            'media_sisa'   => 0.0,
            'tabloid_sisa' => 0.0,
            'other_sisa'   => 0.0,
            'subtotal_sisa'=> 0.0,
        ];
    }

    $groupedArrears[$sid]['months'][$monthKey][$key] += $sisa;
    $groupedArrears[$sid]['months'][$monthKey]['subtotal_sisa'] += $sisa;
}

$arrearsList = collect($groupedArrears)
    ->filter(fn ($entry) => (float) $entry['total_tunggakan'] > 0)
    ->map(function ($entry) {
        $entry['months'] = array_values($entry['months']);
        return $entry;
    })
    ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
    ->values()
    ->all();


    return [
        'branches'        => $branches,
        'branch'          => $branch,
        'period_start'    => $startStr,
        'period_end'      => $endStr,
        'filters'         => [
            'branch_id'    => $branchId,
            'period_start' => $startStr,
            'period_end'   => $endStr,
            'month'        => $month,
            'year'         => $year,
        ],
        'infakPaid'       => $infakPaid,
        'infakUnpaid'     => $infakUnpaid,
        'pengeluaranList' => $pengeluaranList,
        'pengajuanList'   => $pengajuanList,
        'arrearsList'     => $arrearsList,
        'totals'          => [
            'infak_paid'   => (float) collect($infakPaid)->sum('paid_amount'),
            'infak_unpaid' => (float) collect($infakUnpaid)->sum('jumlah_infak'),
            'arrears'      => (float) collect($arrearsList)->sum('total_tunggakan'),
            'pengeluaran'  => (float) collect($pengeluaranList)->sum('jumlah'),
            'pengajuan'    => (float) collect($pengajuanList)->sum('jumlah'),
        ],
    ];
}




private function findMatchingReport(
    ?int $branchId,
    ?string $periodStart,
    ?string $periodEnd,
    ?int $month,
    ?int $year
): ?MonthlyFinancialReport {
    if (! $branchId) {
        return null;
    }

    if ($periodStart && $periodEnd) {
        $byPeriod = MonthlyFinancialReport::query()
            ->where('branch_id', $branchId)
            ->whereDate('period_start', $periodStart)
            ->whereDate('period_end', $periodEnd)
            ->first();

        if ($byPeriod) {
            return $byPeriod;
        }
    }

    if ($month && $year) {
        return MonthlyFinancialReport::query()
            ->where('branch_id', $branchId)
            ->where('month', $month)
            ->where('year', $year)
            ->first();
    }

    return null;
}

private function formatDateString(mixed $value): ?string
{
    if (! $value) {
        return null;
    }

    return Carbon::parse($value)->toDateString();
}


    private function infakRows(int $month, int $year): Collection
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
                DB::raw('COALESCE(bill_items.subtotal, 0) as jumlah_infak'),
                DB::raw('COALESCE(bill_items.paid_amount, 0) as paid_amount')
            )
            ->get();
    }

    private function mapInfakRow(object $row): array
    {
        return [
            'bill_id' => $row->bill_id,
            'student_name' => $row->student_name,
            'jumlah_infak' => (float) $row->jumlah_infak,
            'paid_amount' => (float) $row->paid_amount,
        ];
    }


    private function formatIndonesianMonth(int $month): string
    {
        return match ($month) {
            1  => 'Januari',
            2  => 'Februari',
            3  => 'Maret',
            4  => 'April',
            5  => 'Mei',
            6  => 'Juni',
            7  => 'Juli',
            8  => 'Agustus',
            9  => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
            default => str_pad((string) $month, 2, '0', STR_PAD_LEFT),
        };
    }
}
