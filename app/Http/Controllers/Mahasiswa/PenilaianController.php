<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\AktivitasSistem;
use App\Models\DokumenKpi;
use App\Models\LaporanKpi;
use App\Models\NilaiAkhir;
use App\Models\Notifikasi;
use App\Models\PengajuanKpi;
use App\Models\Penilaian;
use App\Models\User;
use App\Support\Berkas;
use Illuminate\Http\Request;

/** FR-17 (melihat nilai), FR-18 (nilai eksternal), FR-19 & FR-20 (rekapitulasi dan dokumen nilai akhir). */
class PenilaianController extends Controller
{
    public function index(Request $request)
    {
        $pengajuan = $this->pengajuan($request);
        $pengajuan?->load(['penilaian', 'dokumen', 'laporanTerakhir', 'nilaiAkhir', 'tempatKpi', 'kelompok.penempatan.dosen']);

        return view('mahasiswa.penilaian.index', [
            'pengajuan' => $pengajuan,
            'bisaUnggahPenguji' => $pengajuan && $this->bisaUnggahDokumen($pengajuan, 'penilaian_penguji'),
            'bisaUnggahLapangan' => $pengajuan && $this->bisaUnggahDokumen($pengajuan, 'penilaian_lapangan'),
            'bisaUbahPenguji' => $pengajuan && $this->bisaUbah($pengajuan, 'penilaian_penguji', Penilaian::PENGUJI),
            'bisaUbahLapangan' => $pengajuan && $this->bisaUbah($pengajuan, 'penilaian_lapangan', Penilaian::LAPANGAN),
        ]);
    }

    public function cetakDosenPembimbing(Request $request)
    {
        $pengajuan = $this->muatUntukCetak($request);

        $penilaian = $pengajuan->penilaianJenis(Penilaian::PEMBIMBING);
        abort_unless($this->penilaianPembimbingTersedia($pengajuan),
            404, 'Penilaian dosen pembimbing belum ditetapkan.');

        return view('ekspor.penilaian-dosen-pembimbing', compact('pengajuan', 'penilaian'));
    }

    public function cetakTemplatePenguji(Request $request)
    {
        $pengajuan = $this->muatUntukCetak($request);
        abort_unless($this->penilaianPembimbingTersedia($pengajuan), 403,
            'Template penilaian tersedia setelah dosen pembimbing menetapkan nilai.');

        return view('ekspor.template-penilaian-penguji', compact('pengajuan'));
    }

    public function cetakTemplateLapangan(Request $request)
    {
        $pengajuan = $this->muatUntukCetak($request);
        abort_unless($this->penilaianPembimbingTersedia($pengajuan), 403,
            'Template penilaian tersedia setelah dosen pembimbing menetapkan nilai.');

        return view('ekspor.template-penilaian-lapangan', compact('pengajuan'));
    }

    public function cetakRekapitulasi(Request $request)
    {
        $pengajuan = $this->muatUntukCetak($request);
        abort_unless($pengajuan->nilaiAkhir && $this->seluruhDokumenPenilaianTerunggah($pengajuan), 404,
            'Rekapitulasi tersedia setelah ketiga dokumen penilaian diunggah.');

        return view('ekspor.rekapitulasi-penilaian', compact('pengajuan'));
    }

    public function unggahDokumenPembimbing(Request $request)
    {
        $pengajuan = $this->pengajuan($request);
        abort_unless($pengajuan && $this->penilaianPembimbingTersedia($pengajuan), 403,
            'PDF dosen pembimbing tersedia setelah nilai ditetapkan.');

        $dokumen = $pengajuan->dokumenTerakhir('penilaian_pembimbing');
        if (in_array($dokumen?->status_verifikasi, [DokumenKpi::MENUNGGU, DokumenKpi::DIVERIFIKASI], true)) {
            return back()->with('info', 'Dokumen penilaian dosen pembimbing sudah diunggah.');
        }

        $data = $request->validate([
            'dokumen_pembimbing' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        Berkas::simpanDokumen($pengajuan, $data['dokumen_pembimbing'], 'penilaian_pembimbing');
        AktivitasSistem::catat('Dokumen penilaian dosen pembimbing bertanda tangan diunggah', 'penilaian', $pengajuan->mahasiswa_id);
        Notifikasi::kirim(User::where('role', User::ADMIN)->get(), 'Dokumen penilaian dosen pembimbing menunggu verifikasi',
            "{$request->user()->name} mengunggah dokumen penilaian dosen pembimbing.", 'penilaian', $pengajuan->id);

        return back()->with('sukses', 'Dokumen penilaian dosen pembimbing berhasil diunggah.');
    }

    public function simpanNilaiPenguji(Request $request)
    {
        return $this->simpanNilaiEksternal($request, Penilaian::PENGUJI);
    }

    public function simpanNilaiLapangan(Request $request)
    {
        return $this->simpanNilaiEksternal($request, Penilaian::LAPANGAN);
    }

    public function unggahDokumenPenguji(Request $request)
    {
        return $this->unggahDokumenEksternal($request, Penilaian::PENGUJI);
    }

    public function unggahDokumenLapangan(Request $request)
    {
        return $this->unggahDokumenEksternal($request, Penilaian::LAPANGAN);
    }

    private function unggahDokumenEksternal(Request $request, string $jenis)
    {
        $pengajuan = $this->pengajuan($request);
        abort_unless($pengajuan && $pengajuan->status === PengajuanKpi::BERJALAN
            && $this->penilaianPembimbingTersedia($pengajuan), 403,
            'Unggah dokumen setelah laporan disetujui dan nilai dosen pembimbing ditetapkan.');

        $isPenguji = $jenis === Penilaian::PENGUJI;
        $jenisDokumen = $isPenguji ? 'penilaian_penguji' : 'penilaian_lapangan';
        $fieldBerkas = $isPenguji ? 'dokumen_penguji' : 'dokumen_lapangan';
        $label = $isPenguji ? 'dosen penguji' : 'pembimbing lapangan';
        $dokumen = $pengajuan->dokumenTerakhir($jenisDokumen);

        if (in_array($dokumen?->status_verifikasi, [DokumenKpi::MENUNGGU, DokumenKpi::DIVERIFIKASI], true)) {
            return back()->with('info', 'Dokumen penilaian sudah diunggah dan sedang atau telah diverifikasi.');
        }

        $data = $request->validate([
            $fieldBerkas => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        Berkas::simpanDokumen($pengajuan, $data[$fieldBerkas], $jenisDokumen);

        AktivitasSistem::catat("Dokumen penilaian {$label} bertanda tangan diunggah", 'penilaian', $pengajuan->mahasiswa_id);
        Notifikasi::kirim(User::where('role', User::ADMIN)->get(), 'Dokumen penilaian menunggu verifikasi',
            "{$request->user()->name} mengunggah dokumen {$label}. Nilai sistem akan diinput mahasiswa sebelum dokumen dapat diverifikasi.", 'penilaian', $pengajuan->id);

        return back()->with('sukses', "Dokumen {$label} berhasil diunggah. Masukkan nilai sesuai hardcopy untuk melanjutkan.");
    }

    private function simpanNilaiEksternal(Request $request, string $jenis)
    {
        $pengajuan = $this->pengajuan($request);
        $penilaianSaatIni = $pengajuan?->penilaianJenis($jenis);
        abort_unless($pengajuan && $pengajuan->status === PengajuanKpi::BERJALAN
            && $this->penilaianPembimbingTersedia($pengajuan)
            && ($this->seluruhDokumenPenilaianTerunggah($pengajuan)
                || $penilaianSaatIni?->status === Penilaian::REVISI), 403,
            'Unggah ketiga dokumen bertanda tangan sebelum memasukkan nilai baru.');

        $isPenguji = $jenis === Penilaian::PENGUJI;
        $nama = $isPenguji ? 'nama_penguji' : 'nama_pembimbing_lapangan';
        $nilai = $isPenguji ? 'nilai_penguji' : 'nilai_lapangan';
        $jenisDokumen = $isPenguji ? 'penilaian_penguji' : 'penilaian_lapangan';
        $label = $isPenguji ? 'dosen penguji' : 'pembimbing lapangan';

        $dokumen = $pengajuan->dokumenTerakhir($jenisDokumen);
        abort_unless($dokumen?->status_verifikasi === DokumenKpi::MENUNGGU, 403,
            'Unggah dokumen penilaian bertanda tangan sebelum memasukkan nilai.');

        if ($penilaianSaatIni && $penilaianSaatIni->status !== Penilaian::REVISI) {
            return back()->with('info', 'Nilai sudah dimasukkan dan menunggu verifikasi dokumen.');
        }

        $data = $request->validate([
            $nama => ['required', 'string', 'max:100'],
            $nilai => ['required', 'numeric', 'between:0,100'],
        ]);

        Penilaian::updateOrCreate(['mahasiswa_id' => $pengajuan->mahasiswa_id, 'jenis_penilaian' => $jenis], [
            'nilai' => $data[$nilai],
            'catatan' => Penilaian::bungkusCatatan(['nama_penilai' => $data[$nama]]),
            'tanggal_penilaian' => today(),
            'status' => Penilaian::DIINPUT,
        ]);

        $akhir = NilaiAkhir::hitung($pengajuan->mahasiswa_id);
        AktivitasSistem::catat("Nilai {$label} dimasukkan berdasarkan dokumen bertanda tangan", 'penilaian', $pengajuan->mahasiswa_id,
            $akhir ? "Nilai akhir {$akhir->nilai_akhir} ({$akhir->predikat})" : null);
        Notifikasi::kirim(User::where('role', User::ADMIN)->get(), 'Nilai penilaian siap diverifikasi',
            "{$request->user()->name} memasukkan nilai {$label} berdasarkan dokumen bertanda tangan yang telah diunggah.", 'penilaian', $pengajuan->id);

        return back()->with('sukses', $akhir
            ? "Nilai tersimpan. Nilai akhir sementara: {$akhir->nilai_akhir} ({$akhir->predikat})."
            : 'Nilai dan dokumen tersimpan. Nilai akhir dihitung setelah ketiga nilai tersedia.');
    }

    public function nilai(Request $request)
    {
        $pengajuan = $this->pengajuan($request);
        $pengajuan?->load(['penilaian', 'dokumen', 'nilaiAkhir', 'tempatKpi', 'kelompok.penempatan.dosen']);
        $dokumenPenilaianLengkap = $pengajuan && $this->seluruhDokumenPenilaianTerunggah($pengajuan);

        return view('mahasiswa.penilaian.nilai', compact('pengajuan', 'dokumenPenilaianLengkap'));
    }

    public function unggahNilaiAkhir(Request $request)
    {
        $pengajuan = $this->pengajuan($request);
        abort_unless($pengajuan?->nilaiAkhir, 403, 'Nilai akhir belum tersedia.');

        $terakhir = $pengajuan->dokumenTerakhir('nilai_akhir');
        if (in_array($terakhir?->status_verifikasi, [DokumenKpi::DIVERIFIKASI, DokumenKpi::MENUNGGU], true)) {
            return back()->with('info', 'Dokumen nilai akhir sudah diunggah.');
        }

        $request->validate(['berkas' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']]);
        Berkas::simpanDokumen($pengajuan, $request->file('berkas'), 'nilai_akhir');
        AktivitasSistem::catat('Dokumen nilai akhir bertanda tangan diunggah', 'nilai_akhir', $pengajuan->mahasiswa_id);
        Notifikasi::kirim(User::where('role', User::ADMIN)->get(), 'Dokumen nilai akhir menunggu verifikasi',
            "{$request->user()->name} mengunggah dokumen nilai akhir yang sudah disahkan.", 'nilai_akhir', $pengajuan->id);

        return back()->with('sukses', 'Dokumen nilai akhir berhasil diunggah dan menunggu verifikasi admin.');
    }

    private function bisaUnggahDokumen(PengajuanKpi $p, string $jenisDokumen): bool
    {
        return $p->status === PengajuanKpi::BERJALAN
            && $this->penilaianPembimbingTersedia($p)
            && ! in_array($p->dokumenTerakhir($jenisDokumen)?->status_verifikasi, [DokumenKpi::MENUNGGU, DokumenKpi::DIVERIFIKASI], true);
    }

    private function bisaUbah(PengajuanKpi $p, string $jenisDokumen, string $jenisPenilaian): bool
    {
        $dokumen = $p->dokumenTerakhir($jenisDokumen);
        $penilaian = $p->penilaianJenis($jenisPenilaian);

        return $p->status === PengajuanKpi::BERJALAN
            && $this->penilaianPembimbingTersedia($p)
            && ($this->seluruhDokumenPenilaianTerunggah($p)
                || $penilaian?->status === Penilaian::REVISI)
            && $dokumen?->status_verifikasi === DokumenKpi::MENUNGGU
            && (! $penilaian || $penilaian->status === Penilaian::REVISI);
    }

    private function penilaianPembimbingTersedia(PengajuanKpi $pengajuan): bool
    {
        $laporan = $pengajuan->laporanTerakhir;
        $penilaian = $pengajuan->penilaianJenis(Penilaian::PEMBIMBING);

        return in_array($pengajuan->status, [PengajuanKpi::BERJALAN, PengajuanKpi::SELESAI], true)
            && $laporan?->status === LaporanKpi::DISETUJUI
            && $laporan->status_admin === LaporanKpi::ADMIN_DISETUJUI
            && $penilaian?->status === Penilaian::FINAL
            && $penilaian->komponenPembimbingLengkap();
    }

    private function seluruhDokumenPenilaianTerunggah(PengajuanKpi $pengajuan): bool
    {
        foreach (['penilaian_pembimbing', 'penilaian_penguji', 'penilaian_lapangan'] as $jenis) {
            if (! $pengajuan->dokumenTerakhir($jenis)) {
                return false;
            }
        }

        return true;
    }

    private function muatUntukCetak(Request $request): PengajuanKpi
    {
        $pengajuan = $this->pengajuan($request);
        abort_unless($pengajuan, 404, 'Data Kerja Praktik tidak ditemukan.');

        return $pengajuan->load(['mahasiswa', 'tempatKpi', 'periode', 'kelompok.penempatan.dosen', 'penilaian', 'dokumen', 'laporanTerakhir', 'nilaiAkhir']);
    }

    private function pengajuan(Request $request): ?PengajuanKpi
    {
        return $request->user()->mahasiswa->pengajuanKpi()->whereIn('status', [PengajuanKpi::BERJALAN, PengajuanKpi::SELESAI])->latest('id')->first();
    }
}
