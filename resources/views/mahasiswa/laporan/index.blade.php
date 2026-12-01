@extends('layouts.app')
@section('judul', 'Laporan KPI')
@section('subjudul', 'Unggah laporan dan lihat catatan revisi dosen pembimbing')

@section('content')
    @if (! $pengajuan)
        <section class="pk-panel"><div class="pk-empty"><i class="bi bi-file-earmark-richtext" aria-hidden="true"></i><h3>Laporan belum bisa diunggah</h3><p>Laporan dapat diunggah setelah KPI berjalan.</p></div></section>
    @else
        @php
            $akhir = $pengajuan->laporanTerakhir;
            $menungguDosen = $akhir?->status === \App\Models\LaporanKpi::MENUNGGU;
            $menungguAdmin = $akhir?->status === \App\Models\LaporanKpi::DISETUJUI && $akhir->status_admin === \App\Models\LaporanKpi::ADMIN_MENUNGGU;
            $revisiAdmin = $akhir?->status === \App\Models\LaporanKpi::DISETUJUI && $akhir->status_admin === \App\Models\LaporanKpi::ADMIN_REVISI;
            $disetujuiSemua = $akhir?->status === \App\Models\LaporanKpi::DISETUJUI && $akhir->status_admin === \App\Models\LaporanKpi::ADMIN_DISETUJUI;
            $bisa = $pengajuan->status === 'berjalan' && (! $akhir || $akhir->status === \App\Models\LaporanKpi::REVISI || $revisiAdmin);
        @endphp
        <div class="row g-4 mb-2">
            <div class="col-lg-7">
                <section class="pk-panel h-100">
                    <h2 class="pk-panel-title mb-3">Status laporan</h2>
                    @if (! $akhir)<p class="mb-0">Belum ada laporan. Tolong gunakan template laporan program studi.</p>
                    @elseif ($akhir->status === 'revisi')
                        <div class="alert alert-danger mb-0"><div class="fw-semibold">Versi {{ $akhir->versi }} perlu direvisi</div>
                            {{ $akhir->tanda_terbuka }} bagian ditandai <mark>kuning</mark> oleh {{ $pengajuan->pembimbing?->nama_lengkap ?? 'dosen pembimbing' }}. Perbaiki lalu unggah versi baru.</div>
                    @elseif ($menungguDosen)<div class="alert alert-info mb-0">Versi {{ $akhir->versi }} sedang diperiksa dosen pembimbing.</div>
                    @elseif ($revisiAdmin)
                        <div class="alert alert-danger mb-0"><div class="fw-semibold">Versi {{ $akhir->versi }} perlu diperbaiki</div>{{ $akhir->komentar_admin }}. Perbaiki lalu unggah versi baru.</div>
                    @elseif ($menungguAdmin)<div class="alert alert-info mb-0">Versi {{ $akhir->versi }} disetujui dosen pembimbing dan sedang diperiksa admin.</div>
                    @elseif ($disetujuiSemua)<div class="alert alert-success mb-0">Versi {{ $akhir->versi }} disetujui dosen pembimbing dan admin. Lanjutkan ke <a href="{{ route('mahasiswa.penilaian.index') }}" class="alert-link">Penilaian KPI</a>.</div>@endif
                    <h3 class="pk-subtitle mt-4">Template laporan</h3>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('mahasiswa.laporan.template') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1" aria-hidden="true"></i>Unduh Template Laporan KPI Informatika (PDF)</a>
                        <a href="{{ route('mahasiswa.laporan.template', ['lihat' => 1]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat</a>
                    </div>
                </section>
            </div>
            <div class="col-lg-5">
                <section class="pk-panel h-100">
                    <h2 class="pk-panel-title mb-3">{{ $akhir ? 'Unggah versi perbaikan' : 'Unggah laporan akhir' }}</h2>
                    @if ($bisa)
                        <form method="POST" action="{{ route('mahasiswa.laporan.store') }}" enctype="multipart/form-data">@csrf
                            <x-input name="laporan" label="Berkas laporan" type="file" accept=".pdf,.doc,.docx" :required="true" hint="Disarankan PDF agar dosen bisa membaca langsung di browser. Maksimal 20 MB." />
                            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-upload me-1"></i>Unggah versi {{ (int) ($akhir?->versi ?? 0) + 1 }}</button></form>
                    @else
                        <p class="text-secondary mb-0">
                            @if ($menungguDosen) Tunggu hasil pemeriksaan dosen pembimbing.
                            @elseif ($menungguAdmin) Tunggu persetujuan admin.
                            @elseif ($disetujuiSemua) Laporan sudah disetujui dosen pembimbing dan admin.
                            @else KPI sudah tidak berjalan. @endif
                        </p>
                    @endif
                </section>
            </div>
        </div>
        <h2 class="pk-section-title mt-4">Riwayat versi dan bagian yang ditandai</h2>
        @include('shared.laporan', ['daftarLaporan' => $pengajuan->laporan, 'mode' => 'mahasiswa'])
    @endif
@endsection
