@extends('layouts.admin')

@section('title', 'Laporan Peminjaman & Tunggakan — NEVERMORE')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold tracking-wide md:text-2xl">Laporan Peminjaman & Tunggakan</h1>
            <p class="mt-1 text-[11px] text-slate-400 md:text-xs">
                Rekap transaksi peminjaman, keterlambatan, dan total denda perpustakaan.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.reports.loans.excel', request()->query()) }}"
                class="flex items-center gap-1.5 rounded bg-[#22c55e] px-4 py-2 text-xs font-semibold text-white shadow hover:bg-[#16a34a]">
                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 3v12" stroke-linecap="round"/>
                    <path d="M7 10l5 5 5-5" stroke-linejoin="round"/>
                    <path d="M4 21h16" stroke-linecap="round"/>
                </svg>
                Export to Excel
            </a>
            <a href="{{ route('admin.reports.loans.pdf', request()->query()) }}"
                class="flex items-center gap-1.5 rounded bg-[#dc2626] px-4 py-2 text-xs font-semibold text-white shadow hover:bg-[#b91c1c]">
                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 3v12" stroke-linecap="round"/>
                    <path d="M7 10l5 5 5-5" stroke-linejoin="round"/>
                    <path d="M4 21h16" stroke-linecap="round"/>
                </svg>
                Export to PDF
            </a>
        </div>
    </div>

    {{-- ===== Filter laporan ===== --}}
    <form method="GET" action="{{ route('admin.reports.loans') }}"
        class="mt-5 flex flex-wrap items-end gap-2 rounded-xl border border-white/10 bg-[#0d1330] p-3 md:gap-3 md:p-4">
        <div>
            <label for="status" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Status</label>
            <select id="status" name="status"
                class="mt-1 rounded bg-[#1b2342] px-3 py-2 text-xs font-semibold text-slate-200 ring-1 ring-white/10 focus:outline-none">
                <option value="all" @selected($status === 'all')>Semua</option>
                <option value="dipinjam" @selected($status === 'dipinjam')>Sedang Dipinjam</option>
                <option value="dikembalikan" @selected($status === 'dikembalikan')>Dikembalikan</option>
                <option value="terlambat" @selected($status === 'terlambat')>Terlambat</option>
            </select>
        </div>

        <div>
            <label for="from" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Dari Tanggal</label>
            <input id="from" name="from" type="date" value="{{ $from }}"
                class="mt-1 rounded bg-[#1b2342] px-3 py-2 text-xs text-slate-200 ring-1 ring-white/10 focus:outline-none">
        </div>

        <div>
            <label for="to" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Sampai Tanggal</label>
            <input id="to" name="to" type="date" value="{{ $to }}"
                class="mt-1 rounded bg-[#1b2342] px-3 py-2 text-xs text-slate-200 ring-1 ring-white/10 focus:outline-none">
        </div>

        <button class="rounded bg-[#2f4bd7] px-4 py-2 text-xs font-semibold text-white hover:bg-[#2540bd]">
            Terapkan Filter
        </button>
        <a href="{{ route('admin.reports.loans') }}"
            class="rounded bg-white/10 px-4 py-2 text-xs font-semibold text-slate-200 hover:bg-white/20">
            Reset
        </a>
    </form>

    {{-- ===== Ringkasan ===== --}}
    <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-5">
        <x-admin.stat-card label="Total Peminjaman" :value="number_format($summary['total'], 0, ',', '.')" caption="Sesuai filter" />
        <x-admin.stat-card label="Sedang Dipinjam" :value="number_format($summary['active'], 0, ',', '.')" caption="Belum dikembalikan" />
        <x-admin.stat-card label="Dikembalikan" :value="number_format($summary['returned'], 0, ',', '.')" caption="Sudah selesai" />
        <x-admin.stat-card label="Terlambat" :value="number_format($summary['late'], 0, ',', '.')" caption="Melewati tenggat" />
        <x-admin.stat-card label="Total Denda" :value="'Rp '.number_format($summary['total_fine'], 0, ',', '.')" caption="Akumulasi tunggakan" />
    </div>

    {{-- ===== Tabel laporan ===== --}}
    <section class="mt-5 overflow-hidden rounded-xl border border-white/10 bg-[#0d1330]">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] border-collapse text-left text-xs md:text-sm">
                <thead class="bg-[#121a3d] text-[10px] uppercase tracking-wider text-slate-400 md:text-[11px]">
                    <tr>
                        <th class="w-12 border-b border-white/10 px-3 py-3 font-semibold">No</th>
                        <th class="border-b border-white/10 px-3 py-3 font-semibold">Peminjam</th>
                        <th class="border-b border-white/10 px-3 py-3 font-semibold">Buku</th>
                        <th class="border-b border-white/10 px-3 py-3 font-semibold">Tanggal Pinjam</th>
                        <th class="border-b border-white/10 px-3 py-3 font-semibold">Tenggat</th>
                        <th class="border-b border-white/10 px-3 py-3 font-semibold">Tanggal Kembali</th>
                        <th class="border-b border-white/10 px-3 py-3 font-semibold">Status</th>
                        <th class="border-b border-white/10 px-3 py-3 text-center font-semibold">Terlambat</th>
                        <th class="border-b border-white/10 px-3 py-3 text-right font-semibold">Denda</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5 bg-[#0a1029]">
                    @forelse ($rows as $row)
                        <tr class="align-middle transition hover:bg-white/[0.03]">
                            <td class="px-3 py-3 text-slate-400">{{ $row['no'] }}</td>
                            <td class="px-3 py-3">
                                <p class="font-semibold text-white">{{ $row['peminjam'] }}</p>
                                <p class="text-[10px] text-slate-400">{{ $row['email'] }}</p>
                            </td>
                            <td class="max-w-64 px-3 py-3">
                                <p class="font-semibold text-white">{{ $row['buku'] }}</p>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-300">{{ $row['tanggal_pinjam'] }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-300">{{ $row['tenggat'] }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-300">{{ $row['tanggal_kembali'] }}</td>
                            <td class="px-3 py-3">
                                @if ($row['status_key'] === 'dikembalikan')
                                    <span class="rounded bg-emerald-500/15 px-2 py-0.5 text-[10px] font-semibold text-emerald-200 ring-1 ring-emerald-400/30">
                                        {{ $row['status'] }}
                                    </span>
                                @else
                                    <span class="rounded bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold text-amber-200 ring-1 ring-amber-400/30">
                                        {{ $row['status'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-center">
                                @if ($row['late_days'] > 0)
                                    <span class="rounded bg-red-500/15 px-2 py-0.5 text-[10px] font-semibold text-red-200 ring-1 ring-red-400/30">
                                        {{ $row['late_days'] }} hari
                                    </span>
                                @else
                                    <span class="text-[10px] text-slate-500">Tepat waktu</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-slate-200">
                                Rp {{ number_format($row['denda'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-sm text-slate-300">
                                Belum ada data peminjaman untuk filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <p class="mt-3 text-[10px] text-slate-500">
        Denda dihitung Rp {{ number_format(\App\Models\Peminjaman::DENDA_PER_HARI, 0, ',', '.') }} per hari keterlambatan.
    </p>
@endsection
