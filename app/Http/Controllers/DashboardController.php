<?php

namespace App\Http\Controllers;

use App\Models\BookFlag;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Peminjaman;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Eager load kategori beserta jumlah bukunya (untuk label tag).
     *
     * @return array<string, callable>
     */
    private function kategorisRelation(): array
    {
        return [
            'kategoris' => fn ($query) => $query->withCount('bukus'),
        ];
    }

    /**
     * Jumlah buku per pengarang (kolom kecil di samping nama author).
     *
     * @return Collection<string, int>
     */
    private function authorBookCounts(): Collection
    {
        return Buku::query()
            ->selectRaw('pengarang, count(*) as total')
            ->groupBy('pengarang')
            ->pluck('total', 'pengarang');
    }

    /**
     * Ubah model Buku menjadi bentuk array yang dipakai view katalog.
     *
     * @param  array<int, int>  $favorites
     * @param  Collection<string, int>  $authorCounts
     * @param  array<int, int>  $flaggedBookIds
     * @return array<string, mixed>
     */
    private function present(Buku $buku, array $favorites, Collection $authorCounts, array $flaggedBookIds = []): array
    {
        return [
            'id' => $buku->id,
            'judul' => $buku->judul,
            'author' => $buku->pengarang,
            'author_books' => (int) $authorCounts->get($buku->pengarang, 0),
            'tags' => $buku->kategoris->map(fn (Kategori $kategori): array => [
                'nama' => $kategori->nama_kategori,
                'count' => (string) $kategori->bukus_count,
            ])->all(),
            'halaman' => (int) $buku->jumlah_halaman,
            'uploaded' => $buku->created_at?->diffForHumans(),
            'favorit' => (int) $buku->jumlah_favorit,
            'popular' => (int) $buku->populer,
            'tanggal_unggah' => $buku->created_at?->toDateString(),
            'stok' => (int) $buku->stok,
            'cover' => $buku->cover ?? 'from-slate-700 via-slate-900 to-black',
            'cover_url' => $buku->cover_url,
            'inisial' => $buku->inisial ?? '',
            'has_pdf' => filled($buku->pdf_file),
            'is_favorit' => in_array($buku->id, $favorites, true),
            'is_flagged' => in_array($buku->id, $flaggedBookIds, true),
        ];
    }

    /**
     * @param  EloquentCollection<int, Buku>|Collection<int, Buku>  $books
     * @param  array<int, int>  $favorites
     * @param  Collection<string, int>  $authorCounts
     * @param  array<int, int>  $flaggedBookIds
     * @return Collection<int, array<string, mixed>>
     */
    private function presentMany(EloquentCollection|Collection $books, array $favorites, Collection $authorCounts, array $flaggedBookIds = []): Collection
    {
        return collect($books)
            ->map(fn (Buku $buku): array => $this->present($buku, $favorites, $authorCounts, $flaggedBookIds))
            ->values();
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $tag = trim((string) $request->query('tag', ''));
        $author = trim((string) $request->query('author', ''));
        $onlyFavorites = $request->boolean('favorites');
        $favorites = $request->session()->get('favorites', []);
        $flaggedBookIds = BookFlag::query()
            ->where('user_id', $request->user()->id)
            ->pluck('buku_id')
            ->all();

        $books = Buku::query()
            ->with($this->kategorisRelation())
            ->when($q !== '', fn ($builder) => $builder->where(function ($query) use ($q) {
                $query->where('judul', 'like', "%{$q}%")
                    ->orWhere('pengarang', 'like', "%{$q}%");
            }))
            ->when($tag !== '', fn ($builder) => $builder->whereHas(
                'kategoris', fn ($query) => $query->where('nama_kategori', $tag)
            ))
            ->when($author !== '', fn ($builder) => $builder->where('pengarang', 'like', "%{$author}%"))
            ->when($onlyFavorites, fn ($builder) => $builder->whereIn('id', $favorites === [] ? [0] : $favorites))
            ->get();

        $isFiltering = $q !== '' || $tag !== '' || $author !== '' || $onlyFavorites;
        $authorCounts = $this->authorBookCounts();

        $popular = $isFiltering
            ? $books->take(5)
            : $books->sortByDesc('populer')->take(5)->values();

        return view('dashboard.index', [
            'books' => $this->presentMany($books, $favorites, $authorCounts, $flaggedBookIds),
            'popular' => $this->presentMany($popular, $favorites, $authorCounts, $flaggedBookIds),
            'newUploads' => $this->presentMany($books->sortByDesc('created_at')->take(10)->values(), $favorites, $authorCounts, $flaggedBookIds),
            'random' => $this->presentMany($books->shuffle()->take(5)->values(), $favorites, $authorCounts, $flaggedBookIds),
            'tags' => Kategori::query()->orderBy('nama_kategori')->pluck('nama_kategori'),
            'authors' => Buku::query()->orderBy('pengarang')->distinct()->pluck('pengarang'),
            'q' => $q,
            'activeTag' => $tag,
            'activeAuthor' => $author,
            'onlyFavorites' => $onlyFavorites,
            'favorites' => $favorites,
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $buku = Buku::query()->with($this->kategorisRelation())->findOrFail($id);

        $favorites = $request->session()->get('favorites', []);
        $authorCounts = $this->authorBookCounts();
        $flaggedBookIds = BookFlag::query()
            ->where('user_id', $request->user()->id)
            ->pluck('buku_id')
            ->all();

        $newUploads = Buku::query()
            ->with($this->kategorisRelation())
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $activeLoan = Peminjaman::query()
            ->where('user_id', $request->user()->id)
            ->where('buku_id', $buku->id)
            ->where('status', 'dipinjam')
            ->latest('tanggal_pinjam')
            ->first();

        return view('dashboard.show', [
            'book' => $this->present($buku, $favorites, $authorCounts, $flaggedBookIds),
            'newUploads' => $this->presentMany($newUploads, $favorites, $authorCounts, $flaggedBookIds),
            'activeLoan' => $activeLoan,
            'q' => '',
        ]);
    }

    public function toggleFavorite(Request $request, int $id): RedirectResponse
    {
        abort_unless(Buku::query()->whereKey($id)->exists(), 404);

        $favorites = $request->session()->get('favorites', []);

        if (in_array($id, $favorites, true)) {
            $favorites = array_values(array_diff($favorites, [$id]));
        } else {
            $favorites[] = $id;
        }

        $request->session()->put('favorites', $favorites);

        return back();
    }

    public function toggleFlag(Request $request, int $id): RedirectResponse
    {
        abort_unless(Buku::query()->whereKey($id)->exists(), 404);

        $flag = BookFlag::query()->firstOrCreate([
            'user_id' => $request->user()->id,
            'buku_id' => $id,
        ]);

        if ($flag->wasRecentlyCreated) {
            return back()->with('status', 'Buku ditandai sebagai konten bermasalah. Admin akan meninjaunya.');
        }

        $flag->delete();

        return back()->with('status', 'Flag konten untuk buku ini sudah dihapus.');
    }
}
