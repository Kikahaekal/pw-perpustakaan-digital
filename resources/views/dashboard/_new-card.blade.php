{{-- Kartu New Uploads: cover abu terang + label biru (sesuai Figma) --}}
<a href="{{ route('books.show', $book['id']) }}" class="block overflow-hidden rounded-lg">
    <div class="relative flex aspect-[3/4] items-center justify-center overflow-hidden bg-[#d9d9d9] p-2 text-center">
        @if ($book['has_pdf'] ?? false)
            <span class="absolute right-1 top-1 z-10 rounded bg-black/70 px-1.5 py-0.5 text-[9px] font-bold text-white">PDF</span>
        @endif
        @if ($book['cover_url'] ?? null)
            <img src="{{ $book['cover_url'] }}" alt="Cover {{ $book['judul'] }}" class="absolute inset-0 h-full w-full object-cover">
        @else
            <div class="relative">
                <p class="text-2xl font-black text-slate-500">{{ $book['inisial'] }}</p>
                <p class="mt-1 line-clamp-2 text-[11px] leading-tight font-semibold text-slate-500">{{ $book['judul'] }}</p>
            </div>
        @endif
    </div>
    <div class="bg-[#2f4bd7] py-2.5 text-center text-xs font-semibold text-white">{{ $book['judul'] }}</div>
</a>
