<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Peminjaman & Tunggakan</title>
    <style>
        @page {
            margin: 24px;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            color: #1f2937;
            font-size: 10px;
        }

        h1 {
            margin: 0;
            font-size: 18px;
        }

        .subtitle {
            margin: 4px 0 16px;
            color: #6b7280;
            font-size: 11px;
        }

        .meta {
            margin-bottom: 12px;
            font-size: 9px;
            color: #4b5563;
        }

        .summary {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
        }

        .summary td {
            width: 20%;
            padding: 7px 8px;
            border: 1px solid #d1d5db;
            background: #f3f4f6;
        }

        .summary .label {
            display: block;
            color: #6b7280;
            font-size: 8px;
            text-transform: uppercase;
        }

        .summary .value {
            display: block;
            margin-top: 2px;
            font-size: 12px;
            font-weight: bold;
        }

        table.report {
            width: 100%;
            border-collapse: collapse;
        }

        table.report th,
        table.report td {
            padding: 6px 6px;
            border: 1px solid #d1d5db;
            vertical-align: top;
        }

        table.report th {
            background: #1f2937;
            color: #ffffff;
            font-size: 8px;
            text-align: left;
            text-transform: uppercase;
        }

        table.report td {
            font-size: 8.5px;
        }

        table.report tbody tr:nth-child(even) td {
            background: #f9fafb;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .late {
            color: #b91c1c;
            font-weight: bold;
        }

        .footer {
            margin-top: 12px;
            color: #6b7280;
            font-size: 8px;
        }
    </style>
</head>
<body>
    <h1>Laporan Peminjaman & Tunggakan</h1>
    <p class="subtitle">Perpustakaan Digital NEVERMORE</p>

    <div class="meta">
        Dicetak: {{ now()->format('d/m/Y H:i') }}
        @if ($from !== '' || $to !== '')
            &middot; Periode pinjam: {{ $from !== '' ? $from : 'awal' }} s/d {{ $to !== '' ? $to : 'sekarang' }}
        @endif
        &middot; Status: {{ $status === 'all' ? 'Semua' : ucfirst($status) }}
    </div>

    <table class="summary">
        <tr>
            <td>
                <span class="label">Total Peminjaman</span>
                <span class="value">{{ number_format($summary['total'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="label">Sedang Dipinjam</span>
                <span class="value">{{ number_format($summary['active'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="label">Dikembalikan</span>
                <span class="value">{{ number_format($summary['returned'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="label">Terlambat</span>
                <span class="value">{{ number_format($summary['late'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="label">Total Denda</span>
                <span class="value">Rp {{ number_format($summary['total_fine'], 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    <table class="report">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 15%;">Peminjam</th>
                <th style="width: 20%;">Buku</th>
                <th style="width: 10%;">Tanggal Pinjam</th>
                <th style="width: 10%;">Tenggat</th>
                <th style="width: 10%;">Tanggal Kembali</th>
                <th style="width: 10%;">Status</th>
                <th style="width: 8%;">Terlambat</th>
                <th style="width: 13%;">Denda</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="text-center">{{ $row['no'] }}</td>
                    <td>
                        {{ $row['peminjam'] }}<br>
                        <span style="color: #6b7280;">{{ $row['email'] }}</span>
                    </td>
                    <td>{{ $row['buku'] }}</td>
                    <td>{{ $row['tanggal_pinjam'] }}</td>
                    <td>{{ $row['tenggat'] }}</td>
                    <td>{{ $row['tanggal_kembali'] }}</td>
                    <td>{{ $row['status'] }}</td>
                    <td class="text-center {{ $row['late_days'] > 0 ? 'late' : '' }}">
                        {{ $row['late_days'] > 0 ? $row['late_days'].' hari' : '-' }}
                    </td>
                    <td class="text-right">Rp {{ number_format($row['denda'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">Belum ada data peminjaman untuk filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">
        Denda dihitung Rp {{ number_format(\App\Models\Peminjaman::DENDA_PER_HARI, 0, ',', '.') }} per hari keterlambatan.
    </p>
</body>
</html>
