<?php

use App\Models\Buku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('tamu diarahkan ke login saat membuka viewer pdf', function () {
    $buku = Buku::factory()->create(['pdf_file' => 'books/pdfs/buku.pdf']);

    $this->get(route('books.read', $buku))->assertRedirect(route('login'));
    $this->get(route('books.pdf', $buku))->assertRedirect(route('login'));
});

test('user bisa membuka halaman viewer pdf buku', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $buku = Buku::factory()->create([
        'judul' => 'Buku Dengan PDF',
        'pdf_file' => 'books/pdfs/buku.pdf',
    ]);
    Storage::disk('local')->put('books/pdfs/buku.pdf', '%PDF-1.4 dummy');

    $this->actingAs($user)
        ->get(route('books.read', $buku))
        ->assertOk()
        ->assertSee('Buku Dengan PDF')
        ->assertSee('Buka PDF di Tab Baru')
        ->assertSee(route('books.pdf', $buku));
});

test('route pdf mengirim file secara inline', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $buku = Buku::factory()->create(['pdf_file' => 'books/pdfs/buku.pdf']);
    Storage::disk('local')->put('books/pdfs/buku.pdf', '%PDF-1.4 dummy');

    $response = $this->actingAs($user)->get(route('books.pdf', $buku));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
    expect($response->headers->get('content-disposition'))->toContain('inline');
});

test('viewer menampilkan pesan saat pdf belum tersedia', function () {
    $user = User::factory()->create();
    $buku = Buku::factory()->create(['pdf_file' => null]);

    $this->actingAs($user)
        ->get(route('books.read', $buku))
        ->assertOk()
        ->assertSee('PDF buku ini belum tersedia');
});

test('route pdf memberi 404 saat file tidak ada', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $buku = Buku::factory()->create(['pdf_file' => 'books/pdfs/tidak-ada.pdf']);

    $this->actingAs($user)
        ->get(route('books.pdf', $buku))
        ->assertNotFound();
});
