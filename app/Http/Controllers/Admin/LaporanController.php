<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AktivitasSistem;
use App\Models\LaporanKpi;
use App\Models\Notifikasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaporanController extends Controller
{
    private const STATUS = [
        LaporanKpi::ADMIN_MENUNGGU => 'Menunggu',
        LaporanKpi::ADMIN_REVISI => 'Perlu perbaikan',
        LaporanKpi::ADMIN_DISETUJUI => 'Disetujui',
    ];

    public function index(Request $request)
    {
        $status = $request->query('status', LaporanKpi::ADMIN_MENUNGGU);
        abort_unless(array_key_exists($status, self::STATUS), 404);

        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $pencarian = trim($data['q'] ?? '');
        $laporanTerbaru = LaporanKpi::query()->selectRaw('MAX(id)')->groupBy('mahasiswa_id');
        $laporan = LaporanKpi::with('mahasiswa')
            ->whereIn('id', $laporanTerbaru)
            ->where('status', LaporanKpi::DISETUJUI)
            ->where('status_admin', $status)
            ->when($pencarian !== '', fn (Builder $query) => $query->whereHas('mahasiswa', fn (Builder $mahasiswa) => $mahasiswa
                ->where(fn (Builder $cocok) => $cocok
                    ->where('nama_lengkap', 'like', "%{$pencarian}%")
                    ->orWhere('nim', 'like', "%{$pencarian}%"))))
            ->when($status === LaporanKpi::ADMIN_MENUNGGU, fn (Builder $query) => $query->oldest('id'), fn (Builder $query) => $query->latest('admin_diperiksa_at'))
            ->paginate(15)->withQueryString();

        return view('admin.laporan.index', [
            'laporan' => $laporan,
            'status' => $status,
            'statuses' => self::STATUS,
            'pencarian' => $pencarian,
            'jumlahMenunggu' => LaporanKpi::whereIn('id', $laporanTerbaru)
                ->where('status', LaporanKpi::DISETUJUI)
                ->where('status_admin', LaporanKpi::ADMIN_MENUNGGU)
                ->count(),
        ]);
    }

    public function update(Request $request, LaporanKpi $laporan)
    {
        $terbaru = LaporanKpi::where('mahasiswa_id', $laporan->mahasiswa_id)->latest('id')->first();
        abort_unless($terbaru?->is($laporan)
            && $laporan->status === LaporanKpi::DISETUJUI
            && $laporan->status_admin === LaporanKpi::ADMIN_MENUNGGU, 422,
            'Hanya laporan terbaru yang telah disetujui dosen pembimbing dapat diverifikasi.');

        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['setujui', 'revisi'])],
            'komentar_admin' => ['nullable', 'required_if:keputusan,revisi', 'string', 'max:1000'],
        ]);
        $ok = $data['keputusan'] === 'setujui';

        $laporan->update([
            'status_admin' => $ok ? LaporanKpi::ADMIN_DISETUJUI : LaporanKpi::ADMIN_REVISI,
            'komentar_admin' => $data['komentar_admin'] ?? null,
            'admin_diperiksa_at' => now(),
        ]);

        AktivitasSistem::catat(
            "Laporan KPI versi {$laporan->versi} ".($ok ? 'disetujui admin' : 'perlu diperbaiki oleh admin'),
            'laporan',
            $laporan->mahasiswa_id,
            $data['komentar_admin'] ?? null
        );
        Notifikasi::kirim(
            $laporan->mahasiswa,
            $ok ? 'Laporan KPI disetujui admin' : 'Laporan KPI perlu perbaikan admin',
            $ok
                ? "Laporan KPI versi {$laporan->versi} telah disetujui admin. Dosen pembimbing dapat melanjutkan penilaian."
                : ["Laporan KPI versi {$laporan->versi} perlu diperbaiki admin.", 'Catatan admin: '.($data['komentar_admin'] ?? '')],
            'laporan',
            $laporan->id
        );

        return back()->with('sukses', $ok ? 'Laporan akhir disetujui.' : 'Catatan perbaikan laporan dikirim ke mahasiswa.');
    }
}
