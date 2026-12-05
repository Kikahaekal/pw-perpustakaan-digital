<?php

use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createReportLoan(array $overrides = []): Peminjaman
{
    $user = User::factory()->create([
        'fullname' => $overrides['fullname'] ?? 'Peminjam Uji',
        'email' => $overrides['email'] ?? 'peminjam@test.com',
    ]);

    $buku = Buku::factory()->create([
        'judul' => $overrides['judul'] ?? 'Buku Laporan',
    ]);

    return Peminjaman::query()->create([
        'user_id' => $user->id,
        'buku_id' => $buku->id,
        'tanggal_pinjam' => $overrides['tanggal_pinjam'] ?? today()->subDays(10),
        'tenggat' => $overrides['tenggat'] ?? today()->subDays(3),
        'tanggal_kembali' => $overrides['tanggal_kembali'] ?? today(),
        'status' => $overrides['status'] ?? 'dikembalikan',
        'denda' => $overrides['denda'] ?? 0,
    ]);
}

test('admin dapat melihat laporan peminjaman dan tunggakan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    createReportLoan();

    $this->actingAs($admin)
        ->get(route('admin.reports.loans'))
        ->assertOk()
        ->assertSee('Laporan Peminjaman & Tunggakan')
        ->assertSee('Peminjam Uji')
        ->assertSee('Buku Laporan')
        ->assertSee('3 hari')
        ->assertSee('3.000');
});

test('user biasa tidak dapat membuka laporan admin', function () {
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($user)
        ->get(route('admin.reports.loans'))
        ->assertForbidden();
});

test('laporan dapat diunduh dalam format excel', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    createReportLoan();

    $response = $this->actingAs($admin)->get(route('admin.reports.loans.excel'));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect($response->headers->get('content-disposition'))->toContain('laporan-peminjaman-');
});

test('laporan dapat diunduh dalam format pdf', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    createReportLoan();

    $response = $this->actingAs($admin)->get(route('admin.reports.loans.pdf'));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
    expect($response->headers->get('content-disposition'))->toContain('laporan-peminjaman-');
});

test('filter terlambat hanya menampilkan peminjaman yang melewati tenggat', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    createReportLoan(['fullname' => 'Terlambat', 'tenggat' => today()->subDays(2)]);
    createReportLoan([
        'fullname' => 'Tepat Waktu',
        'email' => 'tepat@test.com',
        'judul' => 'Buku Tepat',
        'tanggal_pinjam' => today()->subDays(5),
        'tenggat' => today()->addDays(2),
        'tanggal_kembali' => today(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.loans', ['status' => 'terlambat']))
        ->assertOk()
        ->assertSee('Terlambat')
        ->assertDontSee('Tepat Waktu');
});
