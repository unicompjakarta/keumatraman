<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Laporan {{ sprintf('%02d', $filters['month']) }}/{{ $filters['year'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            background: #f3f4f6;
            color: #111827;
        }
        .toolbar {
            width: 210mm;
            margin: 16px auto 0;
            display: flex;
            justify-content: flex-end;
        }
        .btn {
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 14px;
            cursor: pointer;
        }
        .page {
            width: 210mm;
            min-height: 297mm;
            margin: 16px auto;
            background: white;
            padding: 24px 28px;
            box-shadow: 0 5px 20px rgba(0,0,0,.08);
        }
        .title {
            text-align: center;
            border-bottom: 2px solid #111827;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .title h1 {
            margin: 0;
            font-size: 22px;
            text-transform: uppercase;
        }
        .title h2 {
            margin: 8px 0 0;
            font-size: 15px;
            font-weight: 600;
        }
        .section { margin-top: 22px; }
        .section h3 {
            margin: 0 0 10px;
            font-size: 16px;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 6px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th, .table td {
            border: 1px solid #9ca3af;
            padding: 8px 10px;
            font-size: 12px;
        }
        .table th { background: #f3f4f6; }
        .separator td {
            background: #e5e7eb;
            font-weight: bold;
            text-align: center;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        @media print {
            body { background: white; }
            .toolbar { display: none; }
            .page {
                margin: 0;
                width: 100%;
                min-height: auto;
                box-shadow: none;
                padding: 0;
            }
            @page { size: A4; margin: 16mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="btn" onclick="window.print()">Print / Save PDF</button>
    </div>

    <div class="page">
        <div class="title">
            <h1>Detail Laporan {{ \Carbon\Carbon::create()->month($filters['month'])->translatedFormat('F') }} {{ $filters['year'] }}</h1>
            <h2>{{ optional($branch)->name ?? '-' }}</h2>
        </div>

        <div class="section">
            <h3>1. Rincian Infak</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th>Nama</th>
                        <th width="150">Jumlah Infak</th>
                        <th width="150">Dibayar</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="separator">
                        <td colspan="4">Sudah Bayar</td>
                    </tr>
                    @forelse($infakPaid as $item)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>{{ $item['student_name'] }}</td>
                            <td class="text-right">Rp {{ number_format($item['jumlah_infak'], 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($item['paid_amount'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">Tidak ada data yang sudah bayar</td>
                        </tr>
                    @endforelse
                    <tr>
                        <td colspan="3" class="text-right"><strong>Total Dibayar</strong></td>
                        <td class="text-right"><strong>Rp {{ number_format($totals['infak_paid'], 0, ',', '.') }}</strong></td>
                    </tr>
                    <tr class="separator">
                        <td colspan="4">Belum Bayar (paid_amount = 0)</td>
                    </tr>
                    @forelse($infakUnpaid as $item)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>{{ $item['student_name'] }}</td>
                            <td class="text-right">Rp {{ number_format($item['jumlah_infak'], 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($item['paid_amount'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">Tidak ada data yang belum bayar</td>
                        </tr>
                    @endforelse
                    <tr>
                        <td colspan="2" class="text-right"><strong>Total Infak Belum Bayar</strong></td>
                        <td class="text-right"><strong>Rp {{ number_format($totals['infak_unpaid'], 0, ',', '.') }}</strong></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="section">
            <h3>2. Pengeluaran</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th width="120">Tanggal</th>
                        <th width="140">Kategori</th>
                        <th>Keterangan</th>
                        <th width="150">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pengeluaranList as $item)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td class="text-center">{{ $item['tanggal'] ? \Carbon\Carbon::parse($item['tanggal'])->format('d-m-Y') : '-' }}</td>
                            <td>{{ $item['kategori'] ?? '-' }}</td>
                            <td>{{ $item['keterangan'] ?? '-' }}</td>
                            <td class="text-right">Rp {{ number_format($item['jumlah'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">Belum ada data pengeluaran</td>
                        </tr>
                    @endforelse
                    <tr>
                        <td colspan="4" class="text-right"><strong>Total</strong></td>
                        <td class="text-right"><strong>Rp {{ number_format($totals['pengeluaran'], 0, ',', '.') }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="section">
            <h3>3. Pengajuan</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th width="120">Tanggal</th>
                        <th>Keperluan</th>
                        <th>Keterangan</th>
                        <th width="110">Status</th>
                        <th width="150">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pengajuanList as $item)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td class="text-center">{{ $item['tanggal'] ? \Carbon\Carbon::parse($item['tanggal'])->format('d-m-Y') : '-' }}</td>
                            <td>{{ $item['keperluan'] ?? '-' }}</td>
                            <td>{{ $item['keterangan'] ?? '-' }}</td>
                            <td class="text-center">{{ $item['status'] ?? '-' }}</td>
                            <td class="text-right">Rp {{ number_format($item['jumlah'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">Belum ada data pengajuan</td>
                        </tr>
                    @endforelse
                    <tr>
                        <td colspan="5" class="text-right"><strong>Total</strong></td>
                        <td class="text-right"><strong>Rp {{ number_format($totals['pengajuan'], 0, ',', '.') }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
