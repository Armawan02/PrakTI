<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SDD Tabel 3.13: satu baris per jenis penilaian per mahasiswa.
 * Kolom catatan menyimpan JSON nama penilai dan catatan; nilai pembimbing memakai kolom komponen.
 */
class Penilaian extends Model
{
    public const PEMBIMBING = 'dosen_pembimbing';

    public const PENGUJI = 'dosen_penguji';

    public const LAPANGAN = 'pembimbing_lapangan';

    public const JENIS = [
        self::PEMBIMBING => 'Dosen pembimbing',
        self::PENGUJI => 'Dosen penguji',
        self::LAPANGAN => 'Pembimbing lapangan',
    ];

    public const DRAF = 'draf';

    public const FINAL = 'final';               // nilai dosen pembimbing yang sudah ditetapkan

    public const DIINPUT = 'diinput';           // nilai eksternal menunggu verifikasi dokumen

    public const REVISI = 'revisi';

    public const DIVERIFIKASI = 'diverifikasi';

    protected $table = 'penilaian';

    protected $fillable = [
        'mahasiswa_id', 'jenis_penilaian', 'nilai', 'nilai_pelaksanaan_kpi', 'nilai_laporan',
        'nilai_presentasi', 'catatan', 'tanggal_penilaian', 'status',
    ];

    protected function casts(): array
    {
        return [
            'mahasiswa_id' => 'integer',
            'nilai' => 'float',
            'nilai_pelaksanaan_kpi' => 'float',
            'nilai_laporan' => 'float',
            'nilai_presentasi' => 'float',
            'tanggal_penilaian' => 'date',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function komponenPembimbingLengkap(): bool
    {
        return $this->nilai_pelaksanaan_kpi !== null
            && $this->nilai_laporan !== null
            && $this->nilai_presentasi !== null;
    }

    public function getDataAttribute(): array
    {
        $data = json_decode((string) $this->catatan, true);

        return is_array($data) ? $data : ['catatan' => $this->catatan];
    }

    public function getNamaPenilaiAttribute(): ?string
    {
        return $this->data['nama_penilai'] ?? null;
    }

    public function getRincianAttribute(): array
    {
        return $this->data['rincian'] ?? [];
    }

    public function getCatatanTeksAttribute(): ?string
    {
        return $this->data['catatan'] ?? null;
    }

    public static function bungkusCatatan(array $data): string
    {
        return json_encode(array_filter($data, fn ($v) => $v !== null && $v !== ''), JSON_UNESCAPED_UNICODE);
    }

    public static function hitungNilaiPembimbing(array $rincian): float
    {
        $total = 0;
        foreach (config('prakti.kriteria_pembimbing') as $kunci => $k) {
            $total += ((float) ($rincian[$kunci] ?? 0)) * $k['bobot'] / 100;
        }

        return round($total, 2);
    }

    /**
     * Nilai dosen pembimbing sesuai template resmi: rata-rata tiga komponen.
     *
     * @param  array{nilai_pelaksanaan_kpi: float, nilai_laporan: float, nilai_presentasi: float}  $komponen
     */
    public static function hitungNilaiTemplatePembimbing(array $komponen): float
    {
        return round(array_sum($komponen) / 3, 2);
    }

    public static function predikatPembimbing(float $nilai): string
    {
        return self::predikat($nilai);
    }

    public static function predikat(float $nilai): string
    {
        foreach (config('prakti.skala_huruf') as $aturan) {
            $memenuhiBatas = $aturan['operator'] === '>'
                ? $nilai > $aturan['batas']
                : $nilai >= $aturan['batas'];

            if ($memenuhiBatas) {
                return $aturan['huruf'];
            }
        }

        return 'E';
    }
}
