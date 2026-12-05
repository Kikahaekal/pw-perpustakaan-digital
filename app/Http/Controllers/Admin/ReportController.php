<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Shuchkin\SimpleXLSXGen;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Tampilkan laporan peminjaman & tunggakan.
     */
    public function index(Request $request): View
    {
        return view('admin.reports.loans', $this->reportData($request) + ['q' => '']);
    }

    /**
     * Unduh laporan dalam format Excel (.xlsx).
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $data = $this->reportData($request);
        $rows = [
            ['LAPORAN PEMINJAMAN & TUNGGAKAN'],
            ['Perpustakaan Digital NEVERMORE'],
            ['Dicetak', now()->format('d/m/Y H:i')],
            [],
            ['No', 'Peminjam', 'Email', 'Buku', 'Tanggal Pinjam', 'Tenggat', 'Tanggal Kembali', 'Status', 'Terlambat (hari)', 'Denda (Rp)'],
        ];

        foreach ($data['rows'] as $row) {
            $rows[] = [
                $row['no'],
                $row['peminjam'],
                $row['email'],
                $row['buku'],
                $row['tanggal_pinjam'],
                $row['tenggat'],
                $row['tanggal_kembali'],
                $row['status'],
                $row['late_days'],
                $row['denda'],
            ];
        }

        $rows[] = [];
        $rows[] = ['Total Peminjaman', $data['summary']['total']];
        $rows[] = ['Sedang Dipinjam', $data['summary']['active']];
        $rows[] = ['Sudah Dikembalikan', $data['summary']['returned']];
        $rows[] = ['Terlambat', $data['summary']['late']];
        $rows[] = ['Total Denda (Rp)', $data['summary']['total_fine']];

        $xlsx = SimpleXLSXGen::fromArray($rows, 'Laporan Peminjaman')
            ->setColWidth('A', 6)
            ->setColWidth('B', 24)
            ->setColWidth('C', 28)
            ->setColWidth('D', 32)
            ->setColWidth('E:I', 16)
            ->setColWidth('J', 16);

        return response()->streamDownload(
            fn () => print $xlsx,
            'laporan-peminjaman-'.now()->format('Ymd-His').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /**
     * Unduh laporan dalam format PDF.
     */
    public function exportPdf(Request $request): Response
    {
        $data = $this->reportData($request);

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('admin.reports.loans-pdf', $data)->render());
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="laporan-peminjaman-'.now()->format('Ymd-His').'.pdf"',
        ]);
    }

    /**
     * Ambil data laporan beserta ringkasannya.
     *
     * @return array<string, mixed>
     */
    private function reportData(Request $request): array
    {
        $status = (string) $request->query('status', 'all');
        $status = in_array($status, ['all', 'dipinjam', 'dikembalikan', 'terlambat'], true) ? $status : 'all';
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');

        $peminjamans = Peminjaman::query()
            ->with(['user', 'buku'])
            ->when($from !== '', fn ($query) => $query->whereDate('tanggal_pinjam', '>=', $from))
            ->when($to !== '', fn ($query) => $query->whereDate('tanggal_pinjam', '<=', $to))
            ->when($status === 'dipinjam', fn ($query) => $query->where('status', 'dipinjam'))
            ->when($status === 'dikembalikan', fn ($query) => $query->where('status', 'dikembalikan'))
            ->latest('tanggal_pinjam')
            ->get();

        $rows = $peminjamans
            ->map(function (Peminjaman $peminjaman, int $index): array {
                $lateDays = $peminjaman->hariTerlambat();
                $denda = max((int) $peminjaman->denda, $peminjaman->dendaTerlambat());

                return [
                    'no' => $index + 1,
                    'peminjam' => $peminjaman->user?->fullname ?? 'Pengguna dihapus',
                    'email' => $peminjaman->user?->email ?? '-',
                    'buku' => $peminjaman->buku?->judul ?? 'Buku dihapus',
                    'tanggal_pinjam' => $peminjaman->tanggal_pinjam?->format('d/m/Y') ?? '-',
                    'tenggat' => $peminjaman->tenggat?->format('d/m/Y') ?? '-',
                    'tanggal_kembali' => $peminjaman->tanggal_kembali?->format('d/m/Y') ?? '-',
                    'status_key' => $peminjaman->status,
                    'status' => $peminjaman->status === 'dikembalikan' ? 'Dikembalikan' : 'Dipinjam',
                    'late_days' => $lateDays,
                    'denda' => $denda,
                ];
            })
            ->when($status === 'terlambat', fn (Collection $rows) => $rows->where('late_days', '>', 0))
            ->values();

        return [
            'rows' => $rows,
            'summary' => [
                'total' => $rows->count(),
                'active' => $rows->where('status_key', 'dipinjam')->count(),
                'returned' => $rows->where('status_key', 'dikembalikan')->count(),
                'late' => $rows->where('late_days', '>', 0)->count(),
                'total_fine' => (int) $rows->sum('denda'),
            ],
            'status' => $status,
            'from' => $from,
            'to' => $to,
        ];
    }
}
