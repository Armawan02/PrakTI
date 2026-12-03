<?php

namespace Tests\Unit;

use App\Models\Mahasiswa;
use App\Models\PengajuanKpi;
use App\Models\SuratPermohonanKpi;
use App\Support\SuratPermohonanPdfGenerator;
use Tests\TestCase;

class SuratPermohonanPdfGeneratorTest extends TestCase
{
    public function test_generated_pdf_includes_member_phone_number(): void
    {
        $mahasiswa = new Mahasiswa(['program_studi' => 'Informatika']);
        $pengajuan = new PengajuanKpi;
        $pengajuan->setRelation('mahasiswa', $mahasiswa);

        $surat = new SuratPermohonanKpi([
            'nomor_urut' => 1,
            'nomor_surat' => '1/UN55.F4/KM.22/2026',
            'penerima' => 'Pimpinan',
            'nama_instansi' => 'PT Contoh',
            'kota_instansi' => 'Majene',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-03-01',
            'tanggal_surat' => '2025-12-02',
            'kota_surat' => 'Majene',
            'nama_penandatangan' => 'Nama Penandatangan',
            'nip_penandatangan' => '19911227 201903 1 010',
            'pangkat_golongan' => 'Penata',
            'jabatan_penandatangan' => 'Wakil Dekan III',
            'anggota' => [[
                'nama' => 'Alya Pratama',
                'nim' => 'D0223335',
                'no_hp' => '081234567890',
            ]],
        ]);
        $surat->setRelation('pengajuan', $pengajuan);

        $response = (new SuratPermohonanPdfGenerator)->unduh($surat);
        $pdf = $response->getContent();

        $this->assertIsString($pdf);
        $this->assertStringContainsString('(NO. HP)', $pdf);
        $this->assertStringContainsString('(081234567890)', $pdf);
    }
}
