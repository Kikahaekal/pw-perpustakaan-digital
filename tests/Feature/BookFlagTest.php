<?php

use App\Models\BookFlag;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('tamu diarahkan ke login saat memberi flag konten', function () {
    $buku = Buku::factory()->create();

    $this->post(route('books.flag', $buku))->assertRedirect(route('login'));
});

test('user bisa memberi dan menghapus flag konten buku', function () {
    $user = User::factory()->create();
    $buku = Buku::factory()->create();

    $this->actingAs($user)
        ->post(route('books.flag', $buku))
        ->assertRedirect()
        ->assertSessionHas('status');

    $this->assertDatabaseHas('book_flags', [
        'user_id' => $user->id,
        'buku_id' => $buku->id,
    ]);

    $this->actingAs($user)
        ->post(route('books.flag', $buku))
        ->assertRedirect()
        ->assertSessionHas('status');

    $this->assertDatabaseMissing('book_flags', [
        'user_id' => $user->id,
        'buku_id' => $buku->id,
    ]);
});

test('detail buku menampilkan tombol flag di samping favorite', function () {
    $user = User::factory()->create();
    $buku = Buku::factory()->create(['judul' => 'Buku Untuk Di-flag']);

    $this->actingAs($user)
        ->get(route('books.show', $buku))
        ->assertOk()
        ->assertSee('Favorite (')
        ->assertSee('Flag konten bermasalah')
        ->assertSee(route('books.flag', $buku->id));
});

test('admin dashboard menampilkan data flag content dan statistik aktual', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $reader = User::factory()->create([
        'role' => 'user',
        'fullname' => 'Pelapor Konten',
    ]);
    $buku = Buku::factory()->create(['judul' => 'Buku Bermasalah']);

    Peminjaman::query()->create([
        'user_id' => $reader->id,
        'buku_id' => $buku->id,
        'tanggal_pinjam' => today(),
        'tenggat' => today()->addDays(7),
        'tanggal_kembali' => null,
        'status' => 'dipinjam',
        'denda' => 0,
    ]);

    BookFlag::factory()->create([
        'user_id' => $reader->id,
        'buku_id' => $buku->id,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Flagged Content')
        ->assertSee('Buku Bermasalah')
        ->assertSee('Pelapor Konten');

    $response->assertViewHas('stats', function (array $stats): bool {
        return $stats['titles'] === 1
            && $stats['readers'] === 1
            && $stats['registered_readers'] === 1
            && $stats['monthly_loans'] === 1
            && $stats['flagged'] === 1
            && $stats['flagged_books'] === 1;
    });
});
