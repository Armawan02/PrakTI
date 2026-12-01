@extends('layouts.app')
@section('judul', 'Persetujuan laporan akhir')
@section('subjudul', 'Verifikasi laporan KPI setelah disetujui dosen pembimbing')

@section('content')
    <section class="pk-panel mb-4">
        <div class="pk-panel-head">
            <h2 class="pk-panel-title">Laporan akhir mahasiswa</h2>
            <span class="pk-count-badge">{{ $jumlahMenunggu }} menunggu</span>
        </div>
        <ul class="nav nav-pills gap-2 mb-3">
            @foreach ($statuses as $key => $label)
                <li class="nav-item">
                    <a class="nav-link {{ $status === $key ? 'active' : '' }}"
                       href="{{ route('admin.laporan.index', ['status' => $key, 'q' => $pencarian ?: null]) }}">{{ $label }}</a>
                </li>
            @endforeach
        </ul>
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="d-flex gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="search" name="q" value="{{ $pencarian }}" class="form-control" placeholder="Cari nama atau NIM mahasiswa" aria-label="Cari nama atau NIM mahasiswa">
            <button type="submit" class="btn btn-outline-primary">Cari</button>
        </form>
    </section>

    @forelse ($laporan as $item)
        <section class="pk-panel">
            <div class="row g-3">
                <div class="col-lg-5">
                    <div class="small text-secondary">Laporan KPI versi {{ $item->versi }}</div>
                    <h3 class="pk-panel-title">{{ $item->mahasiswa->nama_lengkap }}</h3>
                    <div class="small text-secondary mb-2">{{ $item->mahasiswa->nim }}</div>
                    <x-berkas :href="route('laporan.berkas', $item)" :nama="$item->nama_file" lihat />
                    <p class="small text-secondary mt-2 mb-0">Diunggah {{ $item->tanggal_upload->translatedFormat('d M Y H:i') }}</p>
                    @if ($item->komentar_dosen)
                        <p class="small mt-2 mb-0"><span class="fw-semibold">Catatan dosen:</span> {{ $item->komentar_dosen }}</p>
                    @endif
                </div>
                <div class="col-lg-7">
                    @if ($status === \App\Models\LaporanKpi::ADMIN_MENUNGGU)
                        <form method="POST" action="{{ route('admin.laporan.update', $item) }}">
                            @csrf
                            @method('PATCH')
                            <label for="komentar-admin-{{ $item->id }}" class="form-label">Catatan <span class="text-secondary fw-normal">(wajib jika minta perbaikan)</span></label>
                            <textarea id="komentar-admin-{{ $item->id }}" name="komentar_admin" rows="2" class="form-control mb-2" maxlength="1000"></textarea>
                            <div class="d-flex flex-wrap gap-2">
                                <button class="btn btn-primary" type="submit" name="keputusan" value="setujui">Setujui laporan</button>
                                <button class="btn btn-outline-danger" type="submit" name="keputusan" value="revisi">Minta perbaikan</button>
                            </div>
                        </form>
                    @else
                        <x-status :value="$item->status_admin" />
                        <p class="small text-secondary mt-2 mb-1">{{ $item->admin_diperiksa_at?->translatedFormat('d M Y H:i') }}</p>
                        @if ($item->komentar_admin)<p class="mb-0">{{ $item->komentar_admin }}</p>@endif
                    @endif
                </div>
            </div>
        </section>
    @empty
        <section class="pk-panel">
            <div class="pk-empty"><i class="bi bi-file-earmark-check" aria-hidden="true"></i><h3>{{ $pencarian !== '' ? 'Laporan tidak ditemukan' : 'Tidak ada laporan di sini' }}</h3></div>
        </section>
    @endforelse
    <div class="mt-3">{{ $laporan->links() }}</div>
@endsection
