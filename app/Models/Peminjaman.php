<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peminjaman extends Model
{
    /**
     * Tarif denda keterlambatan per hari (Rupiah).
     */
    public const DENDA_PER_HARI = 1000;

    protected $table = 'peminjamen';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'buku_id',
        'tanggal_pinjam',
        'tenggat',
        'tanggal_kembali',
        'status',
        'denda',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'tenggat' => 'date',
            'tanggal_kembali' => 'date',
            'denda' => 'integer',
        ];
    }

    /**
     * Jumlah hari keterlambatan dihitung dari tenggat sampai tanggal kembali.
     * Peminjaman yang masih aktif dibandingkan dengan tanggal hari ini.
     */
    public function hariTerlambat(): int
    {
        if (! $this->tenggat) {
            return 0;
        }

        $pembanding = $this->tanggal_kembali ?? today();

        if ($pembanding->lessThanOrEqualTo($this->tenggat)) {
            return 0;
        }

        return (int) $this->tenggat->diffInDays($pembanding);
    }

    /**
     * Total denda berdasarkan tarif harian.
     */
    public function dendaTerlambat(): int
    {
        return $this->hariTerlambat() * self::DENDA_PER_HARI;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Buku, $this>
     */
    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class);
    }
}
