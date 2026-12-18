<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\MonthlyFinancialReport;
use App\Models\MonthlyFinancialReportItem;
use App\Models\Pengajuan;
use App\Models\Pengeluaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Schema;

class MonthlyFinancialReportController extends Controller
{
    public function index(Request $request): Response
    {
        $branches = Branch::orderBy('name')->get();

        $branchId = $request->integer('branch_id') ?: $branches->first()?->id;

        [$periodStart, $periodEnd] = $this->resolvePeriodRange(
            $request->input('period_start'),
            $request->input('period_end'),
            $request->filled('month') ? $request->integer('month') : null,
            $request->filled('year') ? $request->integer('year') : null
        );

        $startDate = $periodStart->copy()->startOfDay();
        $endDate   = $periodEnd->copy()->endOfDay();
        $startStr  = $periodStart->toDateString();
        $endStr    = $periodEnd->toDateString();

        // Kunci 1 laporan per cabang per bulan berpatokan pada bulan & tahun dari period_end
        $month = (int) $periodEnd->month;
        $year  = (int) $periodEnd->year;

        $report = null;
        $summary = [
            'employee_total' => 0,
            'employee_contributor_total' => 0,
            'monthly_target_amount' => 0,
            'opening_balance' => 0,
            'central_fund_received' => 0,
            'mandatory_amount' => 0,
            'total_sent_amount' => 0,
            'sent_date' => now()->toDateString(),
            'notes' => null,
            'expense_total' => 0,
        ];

        $expenses = collect();
        $proposals = collect();

        if ($branchId) {
            $report = MonthlyFinancialReport::with('branch')
                ->where('branch_id', $branchId)
                ->where('month', $month)
                ->where('year', $year)
                ->first();

            $activeBillsQuery = fn () => DB::table('bills')
                ->join('students', 'students.id', '=', 'bills.student_id')
                ->where('bills.month', $month)
                ->where('bills.year', $year)
                ->where('bills.is_excluded', 0)
                ->where('students.is_active', 1);

            $employeeTotal = $activeBillsQuery()->count('bills.id');

            $employeeContributorTotal = $activeBillsQuery()
                ->join('bill_items', 'bill_items.bill_id', '=', 'bills.id')
                ->join('products', 'products.id', '=', 'bill_items.product_id')
                ->whereRaw('LOWER(products.name) = ?', ['infak'])
                ->where('bill_items.paid_amount', '>', 0)
                ->distinct()
                ->count('students.id');

            $infakRows = $activeBillsQuery()
                ->join('bill_items', 'bill_items.bill_id', '=', 'bills.id')
                ->join('products', 'products.id', '=', 'bill_items.product_id')
                ->whereRaw('LOWER(products.name) = ?', ['infak'])
                ->select(
                    DB::raw('COALESCE(bill_items.subtotal, 0) as subtotal'),
                    DB::raw('COALESCE(bill_items.paid_amount, 0) as paid_amount')
                )
                ->get();

            $monthlyTargetAmount = (float) $infakRows->sum('subtotal');
            $mandatoryAmount = (float) $infakRows->sum('paid_amount');
            $totalSentAmount = $mandatoryAmount;

            $previousMonth = $month === 1 ? 12 : $month - 1;
            $previousYear  = $month === 1 ? $year - 1 : $year;

            $previousReport = MonthlyFinancialReport::query()
                ->where('branch_id', $branchId)
                ->where('month', $previousMonth)
                ->where('year', $previousYear)
                ->first();

            $openingBalance = (float) (
                $report?->opening_balance
                ?? $previousReport?->closing_balance
                ?? 0
            );

            $centralFundReceived = (float) ($report?->central_fund_received ?? 0);
            $totalSentAmount = (float) ($report?->total_sent_amount ?? $totalSentAmount);

            $sentDate = $report?->sent_date
                ? Carbon::parse($report->sent_date)->toDateString()
                : now()->toDateString();

            $expenses = Pengeluaran::query()
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->orderBy('tanggal')
                ->orderBy('id')
                ->get();

            // $proposals = Pengajuan::query()
            //     ->whereBetween('tanggal', [$startDate, $endDate])
            //     ->orderByDesc('tanggal')
            //     ->orderByDesc('id')
            //     ->get();
            $proposalQuery = Pengajuan::query();

            if (Schema::hasColumn('pengajuans', 'branch_id')) {
                $proposalQuery->where(function ($q) use ($branchId) {
                    $q->where('branch_id', $branchId)
                        ->orWhereNull('branch_id');
                });
            }

            $proposals = $proposalQuery
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get();


            $summary = [
                'employee_total' => $employeeTotal,
                'employee_contributor_total' => $employeeContributorTotal,
                'monthly_target_amount' => $monthlyTargetAmount,
                'opening_balance' => $openingBalance,
                'central_fund_received' => $centralFundReceived,
                'mandatory_amount' => $mandatoryAmount,
                'total_sent_amount' => $totalSentAmount,
                'sent_date' => $sentDate,
                'notes' => $report?->notes,
                'expense_total' => (float) $expenses->sum(fn ($item) => (float) $item->jumlah),
            ];
        }

        return Inertia::render('MonthlyFinancialReports/Index', [
            'filters' => [
                'branch_id'    => $branchId,
                'period_start' => $startStr,
                'period_end'   => $endStr,
                'month'        => $month,
                'year'         => $year,
            ],
            'branches' => $branches,
            'report' => $report ? array_merge($report->toArray(), [
                'period_start' => $startStr,
                'period_end'   => $endStr,
            ]) : [
                'period_start' => $startStr,
                'period_end'   => $endStr,
            ],
            'summary' => $summary,
            'expenses' => $expenses,
            'proposals' => $proposals,
        ]);
    }

    public function show(Request $request)
    {
        $branches = Branch::orderBy('name')->get();

        $branchId = $request->integer('branch_id') ?: $branches->first()?->id;

        if (! $branchId) {
            abort(404);
        }

        [$periodStart, $periodEnd] = $this->resolvePeriodRange(
            $request->input('period_start'),
            $request->input('period_end'),
            $request->filled('month') ? $request->integer('month') : null,
            $request->filled('year') ? $request->integer('year') : null
        );

        $month = (int) $periodEnd->month;
        $year  = (int) $periodEnd->year;

        $branch = $branches->firstWhere('id', $branchId) ?? Branch::findOrFail($branchId);

        $report = MonthlyFinancialReport::with([
            'branch',
            'items' => fn ($q) => $q->orderByRaw('COALESCE(sort_order, 999999), id'),
        ])
            ->where('branch_id', $branchId)
            ->where('month', $month)
            ->where('year', $year)
            ->first();

        if (! $report) {
            $report = $this->findOrCreateReport(
                $branchId,
                $month,
                $year,
                $periodStart->toDateString(),
                $periodEnd->toDateString()
            );
            $report->load([
                'branch',
                'items' => fn ($q) => $q->orderByRaw('COALESCE(sort_order, 999999), id'),
            ]);
        }

        $items = collect($report->items ?? []);
        $expenseItems = $items->where('type', 'expense')->values();
        $proposalItems = $items->where('type', 'proposal')->values();
        $expenseTotal = (float) $expenseItems->sum(fn ($item) => (float) $item->amount);
        $proposalTotal = (float) $proposalItems->sum(fn ($item) => (float) $item->amount);

        return view('reports.monthly', [
            'branch' => $branch,
            'month' => $month,
            'year' => $year,
            'report' => $report,
            'expenseItems' => $expenseItems,
            'proposalItems' => $proposalItems,
            'expenseTotal' => $expenseTotal,
            'proposalTotal' => $proposalTotal,
        ]);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $branchId = (int) $request->integer('branch_id');

        if ($branchId <= 0) {
            abort(422, 'branch_id wajib diisi');
        }

        [$periodStart, $periodEnd] = $this->resolvePeriodRange(
            $request->input('period_start'),
            $request->input('period_end'),
            $request->filled('month') ? $request->integer('month') : null,
            $request->filled('year') ? $request->integer('year') : null
        );

        $month = (int) $periodEnd->month;
        $year  = (int) $periodEnd->year;

        $branch = Branch::findOrFail($branchId);

        $report = MonthlyFinancialReport::with([
            'branch',
            'items' => fn ($q) => $q->orderByRaw('COALESCE(sort_order, 999999), id'),
        ])
            ->where('branch_id', $branchId)
            ->where('month', $month)
            ->where('year', $year)
            ->first();

        if (! $report) {
            $report = $this->findOrCreateReport(
                $branchId,
                $month,
                $year,
                $periodStart->toDateString(),
                $periodEnd->toDateString()
            );
            $report->load([
                'branch',
                'items' => fn ($q) => $q->orderByRaw('COALESCE(sort_order, 999999), id'),
            ]);
        }

        $items = collect($report->items ?? []);
        $expenseItems = $items->where('type', 'expense')->values();
        $proposalItems = $items->where('type', 'proposal')->values();
        $expenseTotal = (float) $expenseItems->sum(fn ($item) => (float) $item->amount);
        $proposalTotal = (float) $proposalItems->sum(fn ($item) => (float) $item->amount);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setTitle('Laporan Bulanan')
            ->setSubject('Laporan Bulanan')
            ->setDescription('Export Excel untuk edit manual');

        // Sheet 1: Header
        $sheetHeader = $spreadsheet->getActiveSheet();
        $sheetHeader->setTitle('Header');

        $periodText = sprintf('%02d/%d', $month, $year);
        $sheetHeader->fromArray([
            ['Cabang', $branch->name],
            ['Periode', $periodText],
            ['Jumlah Pegawai', (int) ($report->employee_total ?? 0)],
            ['Pegawai Ikut Iuran', (int) ($report->employee_contributor_total ?? 0)],
            ['Target Capaian Bulanan', (float) ($report->monthly_target_amount ?? 0)],
            ['Total Infak Masuk', (float) ($report->mandatory_amount ?? 0)],
            ['Total Kiriman', (float) ($report->total_sent_amount ?? 0)],
            ['Tanggal Kirim', $report->sent_date ? Carbon::parse($report->sent_date)->format('Y-m-d') : ''],
            ['Catatan', (string) ($report->notes ?? '')],
        ], null, 'A1', true);

        $sheetHeader->getStyle('A1:A9')->getFont()->setBold(true);
        $sheetHeader->getColumnDimension('A')->setAutoSize(true);
        $sheetHeader->getColumnDimension('B')->setAutoSize(true);
        $sheetHeader->getStyle('B5:B7')->getNumberFormat()->setFormatCode('#,##0');

        // Sheet 2: Pengeluaran
        $sheetExpense = $spreadsheet->createSheet();
        $sheetExpense->setTitle('Pengeluaran');
        $sheetExpense->fromArray(['ID', 'Tanggal', 'Kategori', 'Uraian', 'Jumlah'], null, 'A1', true);
        $sheetExpense->getStyle('A1:E1')->getFont()->setBold(true);

        $row = 2;
        foreach ($expenseItems as $it) {
            $sheetExpense->fromArray([
                (int) $it->id,
                $it->entry_date ? Carbon::parse($it->entry_date)->format('Y-m-d') : '',
                (string) ($it->category ?? ''),
                (string) ($it->description ?? ''),
                (float) ($it->amount ?? 0),
            ], null, 'A' . $row, true);
            $row++;
        }

        $sheetExpense->setCellValue('D' . $row, 'Total');
        $sheetExpense->setCellValue('E' . $row, $expenseTotal);
        $sheetExpense->getStyle('D' . $row . ':E' . $row)->getFont()->setBold(true);
        if ($row > 2) {
            $sheetExpense->getStyle('E2:E' . $row)->getNumberFormat()->setFormatCode('#,##0');
        }
        foreach (range('A', 'E') as $col) {
            $sheetExpense->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 3: Pengajuan
        $sheetProposal = $spreadsheet->createSheet();
        $sheetProposal->setTitle('Pengajuan');
        $sheetProposal->fromArray(['ID', 'Periode', 'Kategori', 'Uraian', 'Jumlah'], null, 'A1', true);
        $sheetProposal->getStyle('A1:E1')->getFont()->setBold(true);

        $row = 2;
        foreach ($proposalItems as $it) {
            $sheetProposal->fromArray([
                (int) $it->id,
                ($it->target_month && $it->target_year)
                    ? sprintf('%02d/%d', (int) $it->target_month, (int) $it->target_year)
                    : '',
                (string) ($it->category ?? ''),
                (string) ($it->description ?? ''),
                (float) ($it->amount ?? 0),
            ], null, 'A' . $row, true);
            $row++;
        }

        $sheetProposal->setCellValue('D' . $row, 'Total');
        $sheetProposal->setCellValue('E' . $row, $proposalTotal);
        $sheetProposal->getStyle('D' . $row . ':E' . $row)->getFont()->setBold(true);
        if ($row > 2) {
            $sheetProposal->getStyle('E2:E' . $row)->getNumberFormat()->setFormatCode('#,##0');
        }
        foreach (range('A', 'E') as $col) {
            $sheetProposal->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 4: Ringkasan
        $sheetSummary = $spreadsheet->createSheet();
        $sheetSummary->setTitle('Ringkasan');
        $sheetSummary->fromArray([
            ['Saldo Awal', (float) ($report->opening_balance ?? 0)],
            ['Realisasi Pusat Bulan Ini', (float) ($report->central_fund_received ?? 0)],
            ['Total Pengeluaran', $expenseTotal],
            ['Saldo Akhir', (float) ($report->closing_balance ?? 0)],
        ], null, 'A1', true);
        $sheetSummary->getStyle('A1:A4')->getFont()->setBold(true);
        $sheetSummary->getColumnDimension('A')->setAutoSize(true);
        $sheetSummary->getColumnDimension('B')->setAutoSize(true);
        $sheetSummary->getStyle('B1:B4')->getNumberFormat()->setFormatCode('#,##0');

        $spreadsheet->setActiveSheetIndex(0);

        $filename = sprintf(
            'laporan-bulanan-%s-%02d-%d.xlsx',
            preg_replace('/[^a-zA-Z0-9\-_]+/', '-', (string) $branch->name),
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

    public function expensePage(Request $request): Response
    {
        $branches = Branch::orderBy('name')->get();

        $branchId = $request->integer('branch_id') ?: $branches->first()?->id;
        $reqMonth = $request->filled('month') ? $request->integer('month') : null;
        $reqYear  = $request->filled('year') ? $request->integer('year') : null;

        [$periodStart, $periodEnd] = $this->resolvePeriodRange(
            $request->input('period_start'),
            $request->input('period_end'),
            $reqMonth,
            $reqYear
        );

        $month = (int) $periodEnd->month;
        $year  = (int) $periodEnd->year;

        $report = null;
        if ($branchId) {
            $report = MonthlyFinancialReport::with('branch')
                ->where('branch_id', $branchId)
                ->where('month', $month)
                ->where('year', $year)
                ->first();
        }

        $periodStartInput = $request->input('period_start')
            ?: ($report?->period_start ? Carbon::parse($report->period_start)->toDateString() : $periodStart->toDateString());

        $periodEndInput = $request->input('period_end')
            ?: ($report?->period_end ? Carbon::parse($report->period_end)->toDateString() : $periodEnd->toDateString());

        [$periodStart, $periodEnd] = $this->resolvePeriodRange(
            $periodStartInput,
            $periodEndInput,
            null,
            null
        );

        $startDate = $periodStart->copy()->startOfDay();
        $endDate   = $periodEnd->copy()->endOfDay();
        $startStr  = $periodStart->toDateString();
        $endStr    = $periodEnd->toDateString();
        $month     = (int) $periodEnd->month;
        $year      = (int) $periodEnd->year;

        $pengeluaranList = collect();
        $pengajuanList = collect();

        if ($branchId) {
    $pengeluaranList = Pengeluaran::query()
        ->whereBetween('tanggal', [$startDate, $endDate])
        ->orderByDesc('tanggal')
        ->orderByDesc('id')
        ->get();

    $pengajuanQuery = Pengajuan::query();

    if (Schema::hasColumn('pengajuans', 'branch_id')) {
        $pengajuanQuery->where(function ($q) use ($branchId) {
            $q->where('branch_id', $branchId)
                ->orWhereNull('branch_id');
        });
    }

    $pengajuanList = $pengajuanQuery
        ->orderByDesc('tanggal')
        ->orderByDesc('id')
        ->get();
}

        return Inertia::render('Pengeluaran/Index', [
            'filters' => [
                'branch_id'    => $branchId,
                'period_start' => $startStr,
                'period_end'   => $endStr,
                'month'        => $month,
                'year'         => $year,
            ],
            'branches' => $branches,
            'months' => collect(range(1, 12))->map(fn ($m) => [
                'value' => $m,
                'label' => str_pad((string) $m, 2, '0', STR_PAD_LEFT),
            ])->values(),
            'years' => collect(range(now()->year - 3, now()->year + 1))->map(fn ($y) => [
                'value' => $y,
                'label' => (string) $y,
            ])->values(),
            'report' => $report ? array_merge($report->toArray(), [
                'period_start' => $report->period_start
                    ? Carbon::parse($report->period_start)->toDateString()
                    : $startStr,
                'period_end' => $report->period_end
                    ? Carbon::parse($report->period_end)->toDateString()
                    : $endStr,
            ]) : [
                'period_start' => $startStr,
                'period_end'   => $endStr,
            ],
            'pengeluaranList' => $pengeluaranList->all(),
            'pengajuanList'   => $pengajuanList->all(),
        ]);
    }

    public function storeExpense(Request $request)
    {
        $validated = $request->validate([
            'branch_id'    => ['required', 'integer', 'exists:branches,id'],
            'period_start' => ['nullable', 'date'],
            'period_end'   => ['nullable', 'date', 'after_or_equal:period_start'],
            'month'        => ['nullable', 'integer', 'between:1,12'],
            'year'         => ['nullable', 'integer', 'min:2000'],
            'tanggal'      => ['required', 'date'],
            'kategori'     => ['required', 'string', 'max:255'],
            'keterangan'   => ['required', 'string'],
            'jumlah'       => ['required'],
        ]);

        $jumlah = $this->normalizeIdrAmount($validated['jumlah'] ?? null);
        if ($jumlah < 0) {
            abort(422, 'jumlah minimal 0');
        }

        Pengeluaran::create([
            'tanggal'    => $validated['tanggal'],
            'kategori'   => $validated['kategori'],
            'keterangan' => $validated['keterangan'],
            'jumlah'     => $jumlah,
        ]);

        $redirectParams = array_filter([
            'branch_id'    => (int) $validated['branch_id'],
            'period_start' => $validated['period_start'] ?? null,
            'period_end'   => $validated['period_end'] ?? null,
            'month'        => isset($validated['month']) ? (int) $validated['month'] : null,
            'year'         => isset($validated['year']) ? (int) $validated['year'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        return redirect()
            ->route('pengeluaran.index', $redirectParams)
            ->with('success', 'Pengeluaran berhasil ditambahkan.');
    }

    public function storeProposal(Request $request)
    {
        $validated = $request->validate([
            'branch_id'    => ['required', 'integer', 'exists:branches,id'],
            'period_start' => ['nullable', 'date'],
            'period_end'   => ['nullable', 'date', 'after_or_equal:period_start'],
            'month'        => ['nullable', 'integer', 'between:1,12'],
            'year'         => ['nullable', 'integer', 'min:2000'],
            'tanggal'      => ['required', 'date'],
            'keperluan'    => ['required', 'string'],
            'keterangan'   => ['nullable', 'string'],
            'jumlah'       => ['required'],
        ]);

        $jumlah = $this->normalizeIdrAmount($validated['jumlah'] ?? null);
        if ($jumlah < 0) {
            abort(422, 'jumlah minimal 0');
        }

        Pengajuan::create([
            'tanggal'    => $validated['tanggal'],
            'keperluan'  => $validated['keperluan'],
            'keterangan' => $validated['keterangan'] ?? null,
            'jumlah'     => $jumlah,
            'status'     => 'Menunggu',
        ]);

        $redirectParams = array_filter([
            'branch_id'    => (int) $validated['branch_id'],
            'period_start' => $validated['period_start'] ?? null,
            'period_end'   => $validated['period_end'] ?? null,
            'month'        => isset($validated['month']) ? (int) $validated['month'] : null,
            'year'         => isset($validated['year']) ? (int) $validated['year'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        return redirect()
            ->route('pengeluaran.index', $redirectParams)
            ->with('success', 'Pengajuan berhasil ditambahkan.');
    }

    public function storeHeader(Request $request)
    {
        $validated = $request->validate([
            'branch_id'                  => ['required', 'integer', 'exists:branches,id'],
            'period_start'               => ['nullable', 'date'],
            'period_end'                 => ['nullable', 'date', 'after_or_equal:period_start'],
            'month'                      => ['nullable', 'integer', 'min:1', 'max:12'],
            'year'                       => ['nullable', 'integer', 'min:2000'],
            'employee_total'             => ['nullable', 'integer', 'min:0'],
            'employee_contributor_total' => ['nullable', 'integer', 'min:0'],
            'monthly_target_amount'      => ['nullable', 'numeric', 'min:0'],
            'opening_balance'            => ['nullable', 'numeric'],
            'central_fund_received'      => ['nullable', 'numeric'],
            'mandatory_amount'           => ['nullable', 'numeric', 'min:0'],
            'total_sent_amount'          => ['nullable', 'numeric'],
            'sunnah_amount'              => ['nullable', 'numeric', 'min:0'],
            'notes'                      => ['nullable', 'string'],
        ]);

        [$periodStart, $periodEnd] = $this->resolvePeriodRange(
            $validated['period_start'] ?? null,
            $validated['period_end'] ?? null,
            isset($validated['month']) ? (int) $validated['month'] : null,
            isset($validated['year']) ? (int) $validated['year'] : null
        );

        // Kunci 1 laporan per cabang per bulan berpatokan pada bulan & tahun dari period_end
        $reportMonth = (int) $periodEnd->month;
        $reportYear  = (int) $periodEnd->year;

        $report = MonthlyFinancialReport::updateOrCreate(
            [
                'branch_id' => (int) $validated['branch_id'],
                'month'     => $reportMonth,
                'year'      => $reportYear,
            ],
            [
                'period_start'               => $periodStart->toDateString(),
                'period_end'                 => $periodEnd->toDateString(),
                'employee_total'             => (int) ($validated['employee_total'] ?? 0),
                'employee_contributor_total' => (int) ($validated['employee_contributor_total'] ?? 0),
                'monthly_target_amount'      => (float) ($validated['monthly_target_amount'] ?? 0),
                'opening_balance'            => (float) ($validated['opening_balance'] ?? 0),
                'central_fund_received'      => (float) ($validated['central_fund_received'] ?? 0),
                'mandatory_amount'           => (float) ($validated['mandatory_amount'] ?? 0),
                'total_sent_amount'          => (float) ($validated['total_sent_amount'] ?? 0),
                'sunnah_amount'              => (float) ($validated['sunnah_amount'] ?? 0),
                'sent_date'                  => now()->toDateString(),
                'notes'                      => $validated['notes'] ?? null,
                'status'                     => 'draft',
            ]
        );

        $this->generateReportSnapshot($report);
        $report->recalculateClosingBalance();

        return redirect()->route('financial-reports.show', [
            'branch_id'    => $report->branch_id,
            'period_start' => $periodStart->toDateString(),
            'period_end'   => $periodEnd->toDateString(),
            'month'        => $report->month,
            'year'         => $report->year,
        ]);
    }

    public function storeOrUpdateHeader(Request $request)
    {
        return $this->storeHeader($request);
    }

    public function destroyItem(MonthlyFinancialReportItem $item)
    {
        $item->delete();

        return redirect()
            ->back()
            ->with('success', 'Data berhasil dihapus.');
    }

    public function destroyPengeluaran(Pengeluaran $pengeluaran)
    {
        $pengeluaran->delete();

        return redirect()
            ->back()
            ->with('success', 'Pengeluaran berhasil dihapus.');
    }

    public function destroyPengajuan(Pengajuan $pengajuan)
    {
        $pengajuan->delete();

        return redirect()
            ->back()
            ->with('success', 'Pengajuan berhasil dihapus.');
    }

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

    private function findOrCreateReport(
        int $branchId,
        int $month,
        int $year,
        ?string $periodStartInput = null,
        ?string $periodEndInput = null
    ): MonthlyFinancialReport {
        $report = MonthlyFinancialReport::firstOrNew([
            'branch_id' => $branchId,
            'month'     => $month,
            'year'      => $year,
        ]);

        if ($report->exists) {
            return $report;
        }

        $previousMonth = $month === 1 ? 12 : $month - 1;
        $previousYear  = $month === 1 ? $year - 1 : $year;

        $previousReport = MonthlyFinancialReport::query()
            ->where('branch_id', $branchId)
            ->where('month', $previousMonth)
            ->where('year', $previousYear)
            ->first();

        [$periodStart, $periodEnd] = $this->resolvePeriodRange(
            $periodStartInput,
            $periodEndInput,
            $month,
            $year
        );

        $report->fill([
            'period_start'               => $periodStart->toDateString(),
            'period_end'                 => $periodEnd->toDateString(),
            'employee_total'             => 0,
            'employee_contributor_total' => 0,
            'monthly_target_amount'      => 0,
            'opening_balance'            => (float) ($previousReport?->closing_balance ?? 0),
            'central_fund_received'      => 0,
            'total_sent_amount'          => 0,
            'mandatory_amount'           => 0,
            'sunnah_amount'              => 0,
            'sent_date'                  => null,
            'closing_balance'            => (float) ($previousReport?->closing_balance ?? 0),
            'status'                     => 'draft',
            'is_locked'                  => false,
        ]);

        $report->save();

        return $report;
    }

    private function generateReportSnapshot(MonthlyFinancialReport $report): void
    {
        $report->items()->delete();

        [$periodStart, $periodEnd] = $this->resolvePeriodRange(
            $report->period_start ? Carbon::parse($report->period_start)->toDateString() : null,
            $report->period_end ? Carbon::parse($report->period_end)->toDateString() : null,
            (int) $report->month,
            (int) $report->year
        );

        $expenses = Pengeluaran::query()
            ->whereBetween('tanggal', [$periodStart->copy()->startOfDay(), $periodEnd->copy()->endOfDay()])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        foreach ($expenses as $expense) {
            MonthlyFinancialReportItem::create([
                'monthly_financial_report_id' => $report->id,
                'type'                        => 'expense',
                'entry_date'                  => $expense->tanggal,
                'target_month'                => null,
                'target_year'                 => null,
                'category'                    => $expense->kategori,
                'description'                 => $expense->keterangan,
                'amount'                      => $expense->jumlah,
            ]);
        }

        $proposals = Pengajuan::query()
            ->whereBetween('tanggal', [$periodStart->copy()->startOfDay(), $periodEnd->copy()->endOfDay()])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        foreach ($proposals as $proposal) {
            $tanggal = Carbon::parse($proposal->tanggal);

            MonthlyFinancialReportItem::create([
                'monthly_financial_report_id' => $report->id,
                'type'                        => 'proposal',
                'entry_date'                  => $proposal->tanggal,
                'target_month'                => $tanggal->month,
                'target_year'                 => $tanggal->year,
                'category'                    => $proposal->keperluan,
                'description'                 => $proposal->keterangan ?: '-',
                'amount'                      => $proposal->jumlah,
            ]);
        }
    }

    private function normalizeIdrAmount(mixed $value): float
    {
        if ($value === null) {
            return 0;
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return 0;
        }

        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $raw)) {
            return (float) str_replace('.', '', $raw);
        }

        if (preg_match('/^\d{1,3}(,\d{3})+$/', $raw)) {
            return (float) str_replace(',', '', $raw);
        }

        if (str_contains($raw, ',') && ! str_contains($raw, '.')) {
            $raw = str_replace(',', '.', $raw);
        }

        return (float) $raw;
    }
}
