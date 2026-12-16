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

    private function buildDetailPayload(Request $request): array
    {
        $branches = Branch::orderBy('name')->get();
        $branchId = $request->integer('branch_id') ?: $branches->first()?->id;
        $month = (int) ($request->input('month') ?: $request->input('bulan') ?: now()->month);
        $year = (int) ($request->input('year') ?: $request->input('tahun') ?: now()->year);

        $branch = $branches->firstWhere('id', $branchId);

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
            ->whereMonth('tanggal', $month)
            ->whereYear('tanggal', $year)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'tanggal' => $item->tanggal
                    ? Carbon::parse($item->tanggal)->toDateString()
                    : null,
                'kategori' => $item->kategori,
                'keterangan' => $item->keterangan,
                'jumlah' => (float) $item->jumlah,
            ])
            ->all();

        $pengajuanList = Pengajuan::query()
            ->whereMonth('tanggal', $month)
            ->whereYear('tanggal', $year)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'tanggal' => $item->tanggal
                    ? Carbon::parse($item->tanggal)->toDateString()
                    : null,
                'keperluan' => $item->keperluan,
                'keterangan' => $item->keterangan,
                'status' => $item->status,
                'jumlah' => (float) $item->jumlah,
            ])
            ->all();

        return [
            'branches' => $branches,
            'branch' => $branch,
            'filters' => [
                'branch_id' => $branchId,
                'month' => $month,
                'year' => $year,
            ],
            'infakPaid' => $infakPaid,
            'infakUnpaid' => $infakUnpaid,
            'pengeluaranList' => $pengeluaranList,
            'pengajuanList' => $pengajuanList,
            'totals' => [
                'infak_paid' => (float) collect($infakPaid)->sum('paid_amount'),
                'infak_unpaid' => (float) collect($infakUnpaid)->sum('jumlah_infak'),
                'pengeluaran' => (float) collect($pengeluaranList)->sum('jumlah'),
                'pengajuan' => (float) collect($pengajuanList)->sum('jumlah'),
            ],
        ];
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
}
