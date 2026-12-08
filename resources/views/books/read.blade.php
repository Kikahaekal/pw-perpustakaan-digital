@extends('layouts.booklet')

@section('title', 'Baca '.$buku->judul.' — BOOKLET')

@section('content')
    <section class="bg-[#0d1330] px-3 py-4 md:px-8">
        <div class="mx-auto max-w-7xl">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-slate-400">Membaca buku</p>
                    <h1 class="mt-1 text-lg font-bold tracking-wide md:text-2xl">{{ $buku->judul }}</h1>
                    <p class="mt-1 text-xs text-slate-400">{{ $buku->pengarang }}</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('books.show', $buku) }}"
                        class="rounded bg-white/10 px-4 py-2 text-xs font-semibold text-slate-200 hover:bg-white/20">
                        Kembali ke Detail
                    </a>
                    @if ($hasPdf)
                        <a href="{{ route('books.pdf', $buku) }}" target="_blank" rel="noopener"
                            class="rounded bg-[#2f4bd7] px-4 py-2 text-xs font-semibold text-white hover:bg-[#2540bd]">
                            Buka PDF di Tab Baru
                        </a>
                    @endif
                </div>
            </div>

            @if ($hasPdf)
                <div class="overflow-hidden rounded-xl border border-white/10 bg-white shadow-2xl">
                    <iframe src="{{ route('books.pdf', $buku) }}#view=FitH&toolbar=1&navpanes=0"
                        title="PDF {{ $buku->judul }}"
                        class="h-[calc(100vh-220px)] min-h-[520px] w-full"></iframe>
                </div>
            @else
                <div class="rounded-xl border border-amber-400/30 bg-amber-500/10 px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-amber-100">PDF buku ini belum tersedia.</p>
                    <p class="mt-1 text-xs text-amber-200/70">Admin belum mengunggah file PDF untuk buku ini.</p>
                    <a href="{{ route('books.show', $buku) }}"
                        class="mt-4 inline-block rounded bg-[#2f4bd7] px-4 py-2 text-sm font-semibold text-white hover:bg-[#2540bd]">
                        Kembali ke Detail
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
