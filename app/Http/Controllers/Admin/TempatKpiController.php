<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AktivitasSistem;
use App\Models\TempatKpi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** FR-24: informasi tempat KPI (SDD Tabel 3.4). Tempat berstatus aktif tampil di landing page. */
class TempatKpiController extends Controller
{
    public function index(Request $request)
    {
        $tempat = TempatKpi::withCount('pengajuan')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("status = 'usulan' desc")->orderBy('nama_instansi')->get();

        return view('admin.tempat.index', compact('tempat'));
    }

    public function create() { return view('admin.tempat.form', ['tempat' => new TempatKpi(['status' => TempatKpi::AKTIF, 'provinsi' => 'Sulawesi Barat'])]); }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        unset($data['gambar']);

        $t = TempatKpi::create($data);
        if ($request->hasFile('gambar')) {
            $t->update(['gambar' => $request->file('gambar')->store('tempat-kpi', 'public')]);
        }
        AktivitasSistem::catat("Menambah tempat KPI {$t->nama_instansi}", 'tempat', $t->id);

        return redirect()->route('admin.tempat.index')->with('sukses', 'Tempat KPI ditambahkan.');
    }

    public function edit(TempatKpi $tempat) { return view('admin.tempat.form', compact('tempat')); }

    public function update(Request $request, TempatKpi $tempat)
    {
        $data = $this->validasi($request);
        unset($data['gambar']);

        $gambarLama = $tempat->gambar;
        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('tempat-kpi', 'public');
        }

        $tempat->update($data);
        if ($request->hasFile('gambar') && $gambarLama) {
            Storage::disk('public')->delete($gambarLama);
        }
        AktivitasSistem::catat("Memperbarui tempat KPI {$tempat->nama_instansi}", 'tempat', $tempat->id);

        return redirect()->route('admin.tempat.index')->with('sukses', 'Informasi tempat KPI diperbarui.');
    }

    public function destroy(TempatKpi $tempat)
    {
        if ($tempat->pengajuan()->exists()) {
            return back()->with('gagal', 'Tempat ini dipakai pengajuan mahasiswa. Ubah statusnya menjadi nonaktif agar tidak tampil.');
        }
        if ($tempat->gambar) {
            Storage::disk('public')->delete($tempat->gambar);
        }
        $tempat->delete();

        return back()->with('sukses', 'Tempat KPI dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama_instansi' => ['required', 'string', 'max:100'],
            'jenis_instansi' => ['required', 'string', 'max:50'],
            'alamat' => ['required', 'string', 'max:500'],
            'kota' => ['required', 'string', 'max:50'],
            'provinsi' => ['required', 'string', 'max:50'],
            'nama_pic' => ['nullable', 'string', 'max:100'],
            'email_pic' => ['nullable', 'email', 'max:100'],
            'no_hp_pic' => ['nullable', 'string', 'max:15'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', Rule::in([TempatKpi::AKTIF, TempatKpi::NONAKTIF, TempatKpi::USULAN])],
        ]);
    }
}
