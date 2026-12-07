<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Keuangan {{ \App\Services\InvoiceService::formatIndonesianPeriod($period) }} - KosKu</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            line-height: 1.45;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 24px;
            background: #001f57;
            color: #ffffff;
            box-shadow: 0 2px 10px rgb(0 0 0 / 15%);
        }
        .toolbar-actions {
            display: flex;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 0;
        }
        .btn-primary {
            background: #ffffff;
            color: #001f57;
        }
        .btn-secondary {
            background: rgb(255 255 255 / 15%);
            color: #ffffff;
        }
        .sheet {
            max-width: 210mm;
            margin: 24px auto;
            padding: 20mm;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgb(15 23 42 / 8%);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding-bottom: 14px;
            border-bottom: 2px solid #001f57;
        }
        .brand {
            font-size: 20px;
            font-weight: 800;
            color: #001f57;
            margin: 0;
        }
        .subtitle {
            margin: 3px 0 0;
            font-size: 12px;
            color: #475569;
        }
        .meta {
            text-align: right;
            font-size: 12px;
            color: #334155;
        }
        .meta strong {
            color: #0f172a;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin: 18px 0 20px;
        }
        .summary-box {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            background: #f8fafc;
        }
        .summary-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
        }
        .summary-value {
            margin-top: 4px;
            font-size: 15px;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: #0f172a;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: left;
        }
        th {
            background: #001f57;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        tfoot td {
            background: #eff6ff;
            font-weight: 800;
            color: #001f57;
        }
        .footer-sign {
            margin-top: 32px;
            display: flex;
            justify-content: flex-end;
        }
        .sign-box {
            width: 210px;
            text-align: center;
            font-size: 12px;
            color: #334155;
        }
        .sign-space {
            height: 54px;
        }
        @media print {
            body {
                background: #ffffff;
            }
            .toolbar {
                display: none !important;
            }
            .sheet {
                margin: 0;
                padding: 0;
                box-shadow: none;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong>Pratinjau Laporan Keuangan (PDF)</strong>
            <span style="font-size: 12px; opacity: 0.85; margin-left: 8px;">{{ \App\Services\InvoiceService::formatIndonesianPeriod($period) }}</span>
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('reports.index', ['period' => $period, 'property_id' => $selectedProperty?->id]) }}" class="btn btn-secondary">Kembali</a>
            <button type="button" onclick="window.print()" class="btn btn-primary">Simpan PDF / Cetak</button>
        </div>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <h1 class="brand">KosKu — Laporan Keuangan Bulanan</h1>
                <p class="subtitle">Properti: <strong>{{ $selectedProperty?->name ?? 'Semua Properti' }}</strong></p>
            </div>
            <div class="meta">
                <div>Periode: <strong>{{ \App\Services\InvoiceService::formatIndonesianPeriod($period) }}</strong></div>
                <div>Dicetak: <strong>{{ now()->translatedFormat('d M Y, H:i') }}</strong></div>
            </div>
        </div>

        <div class="summary-grid">
            <div class="summary-box">
                <div class="summary-label">Kas Terkonfirmasi</div>
                <div class="summary-value">Rp{{ number_format($confirmedCashIncome, 0, ',', '.') }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Total Ditagih</div>
                <div class="summary-value">Rp{{ number_format($totalBilled, 0, ',', '.') }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Sisa Piutang</div>
                <div class="summary-value">Rp{{ number_format($totalUncollected, 0, ',', '.') }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Denda Tertagih</div>
                <div class="summary-value">Rp{{ number_format($totalPenalties, 0, ',', '.') }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 36px;">No</th>
                    <th>Properti</th>
                    <th>Kamar</th>
                    <th>Penghuni</th>
                    <th>Status</th>
                    <th class="num">Total Tagihan</th>
                    <th class="num">Terbayar</th>
                    <th class="num">Sisa</th>
                    <th>Jatuh Tempo</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $inv)
                    @php
                        $paid = (int) $inv->paidAmount();
                        $remaining = max(0, (int) $inv->total - $paid);
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $inv->tenancy->room->property->name }}</td>
                        <td>{{ $inv->tenancy->room->number }}</td>
                        <td>{{ $inv->tenancy->tenant->name }}</td>
                        <td>{{ $inv->status_label }}</td>
                        <td class="num">Rp{{ number_format($inv->total, 0, ',', '.') }}</td>
                        <td class="num">Rp{{ number_format($paid, 0, ',', '.') }}</td>
                        <td class="num">Rp{{ number_format($remaining, 0, ',', '.') }}</td>
                        <td>{{ \Carbon\Carbon::parse($inv->due_date)->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 20px; color: #64748b;">Belum ada data tagihan pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5">TOTAL KESELURUHAN</td>
                    <td class="num">Rp{{ number_format($totalBilled, 0, ',', '.') }}</td>
                    <td class="num">Rp{{ number_format($totalPaid, 0, ',', '.') }}</td>
                    <td class="num">Rp{{ number_format($totalUncollected, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-sign">
            <div class="sign-box">
                <div>Mengetahui, Pemilik Kos</div>
                <div class="sign-space"></div>
                <div><strong>{{ $owner->name }}</strong></div>
            </div>
        </div>
    </div>
</body>
</html>
