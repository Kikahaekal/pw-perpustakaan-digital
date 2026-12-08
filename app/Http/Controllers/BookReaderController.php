<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookReaderController extends Controller
{
    /**
     * Tampilkan halaman viewer PDF untuk buku yang dipilih.
     */
    public function show(Buku $buku): View
    {
        return view('books.read', [
            'buku' => $buku,
            'hasPdf' => filled($buku->pdf_file) && Storage::disk('local')->exists($buku->pdf_file),
        ]);
    }

    /**
     * Kirim file PDF secara inline agar bisa dirender oleh browser.
     */
    public function stream(Buku $buku): BinaryFileResponse
    {
        abort_unless(
            filled($buku->pdf_file) && Storage::disk('local')->exists($buku->pdf_file),
            404,
            'File PDF buku tidak ditemukan.'
        );

        return response()->file(Storage::disk('local')->path($buku->pdf_file), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.basename($buku->pdf_file).'"',
        ]);
    }
}
