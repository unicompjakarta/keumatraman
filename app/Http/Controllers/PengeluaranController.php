<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Models\Pengeluaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;




class PengeluaranController extends Controller
{
    public function index(Request $request)
{
    $validated = $request->validate([
        'branch_id'    => ['nullable'],
        'period_start' => ['nullable', 'date'],
        'period_end'   => ['nullable', 'date', 'after_or_equal:period_start'],
    ]);

    [$periodStart, $periodEnd] = $this->resolvePeriodRange(
        $validated['period_start'] ?? null,
        $validated['period_end'] ?? null
    );

    $branchId  = $validated['branch_id'] ?? null;
    $startDate = $periodStart->copy()->startOfDay();
    $endDate   = $periodEnd->copy()->endOfDay();

    $pengeluaranQuery = Pengeluaran::query()
        ->whereBetween('tanggal', [$startDate, $endDate]);

    $pengajuanQuery = Pengajuan::query();

    if (!empty($branchId) && Schema::hasColumn('pengeluarans', 'branch_id')) {
        $pengeluaranQuery->where('branch_id', $branchId);
    }

    if (!empty($branchId) && Schema::hasColumn('pengajuans', 'branch_id')) {
    $pengajuanQuery->where(function ($q) use ($branchId) {
        $q->where('branch_id', $branchId)
          ->orWhereNull('branch_id');
    });
}


    $pengeluaranList = $pengeluaranQuery
        ->orderByDesc('tanggal')
        ->orderByDesc('id')
        ->get();

    $pengajuanList = $pengajuanQuery
        ->orderByDesc('tanggal')
        ->orderByDesc('id')
        ->get();

    $startStr = $periodStart->toDateString();
    $endStr   = $periodEnd->toDateString();




    return Inertia::render('Pengeluaran/Index', [
        'pengeluaranList' => $pengeluaranList,
        'pengajuanList'   => $pengajuanList,
        'filters'         => [
            'branch_id'    => $branchId ?? '',
            'period_start' => $startStr,
            'period_end'   => $endStr,
        ],
        'report' => [
            'period_start' => $startStr,
            'period_end'   => $endStr,
        ],
    ]);
}


    public function storePengeluaran(Request $request)
    {
        $validated = $request->validate([
            'branch_id'    => ['nullable'],
            'period_start' => ['nullable', 'date'],
            'period_end'   => ['nullable', 'date', 'after_or_equal:period_start'],
            'tanggal'      => ['required', 'date'],
            'kategori'     => ['required', 'string', 'max:100'],
            'keterangan'   => ['required', 'string', 'max:255'],
            'jumlah'       => ['required', 'numeric', 'min:1'],
        ]);

        $payload = [
            'tanggal'    => Carbon::parse($validated['tanggal'])->toDateString(),
            'kategori'   => $validated['kategori'],
            'keterangan' => $validated['keterangan'],
            'jumlah'     => $validated['jumlah'],
        ];

        if (!empty($validated['branch_id']) && Schema::hasColumn('pengeluarans', 'branch_id')) {
            $payload['branch_id'] = $validated['branch_id'];
        }

        Pengeluaran::create($payload);

        $redirectParams = array_filter([
            'branch_id'    => $validated['branch_id'] ?? null,
            'period_start' => $validated['period_start'] ?? null,
            'period_end'   => $validated['period_end'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        return redirect()
            ->route('pengeluaran.index', $redirectParams)
            ->with('success', 'Pengeluaran berhasil disimpan');
    }

    // public function storePengajuan(Request $request)
    // {
    //     $validated = $request->validate([
    //         'branch_id'    => ['nullable'],
    //         'period_start' => ['nullable', 'date'],
    //         'period_end'   => ['nullable', 'date', 'after_or_equal:period_start'],
    //         'tanggal'      => ['required', 'date'],
    //         'keperluan'    => ['required', 'string', 'max:255'],
    //         'keterangan'   => ['nullable', 'string', 'max:255'],
    //         'jumlah'       => ['required', 'numeric', 'min:1'],
    //     ]);

    //     $payload = [
    //         'tanggal'    => Carbon::parse($validated['tanggal'])->toDateString(),
    //         'keperluan'  => $validated['keperluan'],
    //         'keterangan' => $validated['keterangan'] ?? null,
    //         'jumlah'     => $validated['jumlah'],
    //         'status'     => 'Menunggu',
    //     ];

    //     if (!empty($validated['branch_id']) && Schema::hasColumn('pengajuans', 'branch_id')) {
    //         $payload['branch_id'] = $validated['branch_id'];
    //     }

    //     Pengajuan::create($payload);

    //     $redirectParams = array_filter([
    //         'branch_id'    => $validated['branch_id'] ?? null,
    //         'period_start' => $validated['period_start'] ?? null,
    //         'period_end'   => $validated['period_end'] ?? null,
    //     ], fn ($v) => $v !== null && $v !== '');

    //     return redirect()
    //         ->route('pengeluaran.index', $redirectParams)
    //         ->with('success', 'Pengajuan berhasil disimpan');
    // }
    public function storePengajuan(Request $request)
{
    $validated = $request->validate([
        'branch_id'    => ['nullable'],
        'period_start' => ['nullable', 'date'],
        'period_end'   => ['nullable', 'date', 'after_or_equal:period_start'],
        'tanggal'      => ['nullable', 'date'],
        'keperluan'    => ['required', 'string', 'max:255'],
        'keterangan'   => ['nullable', 'string', 'max:255'],
        'jumlah'       => ['required', 'numeric', 'min:1'],
    ]);

    $payload = [
        'tanggal'    => !empty($validated['tanggal'])
            ? Carbon::parse($validated['tanggal'])->toDateString()
            : now()->toDateString(),
        'keperluan'  => $validated['keperluan'],
        'keterangan' => $validated['keterangan'] ?? null,
        'jumlah'     => $validated['jumlah'],
        'status'     => 'Aktif',
    ];

    if (!empty($validated['branch_id']) && Schema::hasColumn('pengajuans', 'branch_id')) {
        $payload['branch_id'] = $validated['branch_id'];
    }

    Pengajuan::create($payload);

    $redirectParams = array_filter([
        'branch_id'    => $validated['branch_id'] ?? null,
        'period_start' => $validated['period_start'] ?? null,
        'period_end'   => $validated['period_end'] ?? null,
    ], fn ($v) => $v !== null && $v !== '');

    return redirect()
        ->route('pengeluaran.index', $redirectParams)
        ->with('success', 'Daftar pengajuan rutin berhasil ditambahkan');
}


    private function resolvePeriodRange(?string $startInput, ?string $endInput): array
    {
        if ($startInput && $endInput) {
            return [
                Carbon::parse($startInput)->startOfDay(),
                Carbon::parse($endInput)->startOfDay(),
            ];
        }

        $today = Carbon::today();

        if ($startInput && !$endInput) {
            $start = Carbon::parse($startInput)->startOfDay();
            $end   = (clone $start)->addMonthNoOverflow()->day(20)->startOfDay();
            return [$start, $end];
        }

        if (!$startInput && $endInput) {
            $end   = Carbon::parse($endInput)->startOfDay();
            $start = (clone $end)->subMonthNoOverflow()->day(21)->startOfDay();
            return [$start, $end];
        }

        if ($today->day <= 20) {
            $end   = (clone $today)->subMonthNoOverflow()->day(20)->startOfDay();
            $start = (clone $end)->subMonthNoOverflow()->day(21)->startOfDay();
        } else {
            $start = (clone $today)->subMonthNoOverflow()->day(21)->startOfDay();
            $end   = (clone $today)->day(20)->startOfDay();
        }

        return [$start, $end];
    }
}
