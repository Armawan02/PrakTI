@extends('layouts.app')
@section('judul', 'Penilaian KPI')
@section('subjudul', 'Nilai dosen pembimbing, dosen penguji, dan pembimbing lapangan')

@section('content')
    @if (! $pengajuan)
        <section class="pk-panel"><div class="pk-empty"><i class="bi bi-clipboard-check" aria-hidden="true"></i><h3>Penilaian belum tersedia</h3><p>Penilaian dibuka setelah laporan akhir disetujui dosen pembimbing dan admin.</p></div></section>
    @else
        @php
            $pPenguji = $pengajuan->penilaianJenis('dosen_penguji'); $pLapangan = $pengajuan->penilaianJenis('pembimbing_lapangan');
            $dokPembimbing = $pengajuan->dokumenTerakhir('penilaian_pembimbing');
            $dokPenguji = $pengajuan->dokumenTerakhir('penilaian_penguji'); $dokLapangan = $pengajuan->dokumenTerakhir('penilaian_lapangan');
            $dokumenPenilaianLengkap = $dokPembimbing && $dokPenguji && $dokLapangan;
            $laporanTerakhir = $pengajuan->laporanTerakhir;
            $laporanOk = $laporanTerakhir?->status === \App\Models\LaporanKpi::DISETUJUI
                && $laporanTerakhir->status_admin === \App\Models\LaporanKpi::ADMIN_DISETUJUI;
            $pb = $pengajuan->penilaianJenis('dosen_pembimbing');
            $komponenPembimbingLengkap = $pb?->komponenPembimbingLengkap() ?? false;
            $penilaianPembimbingSiap = $laporanOk && $pb?->status === \App\Models\Penilaian::FINAL && $komponenPembimbingLengkap;
        @endphp
        <section class="pk-panel mb-4">
            <div class="pk-panel-head"><h2 class="pk-panel-title">Komponen nilai</h2><a href="{{ route('mahasiswa.nilai.index') }}" class="small fw-semibold">Rekapitulasi nilai</a></div>
            @include('shared.penilaian', ['pengajuan' => $pengajuan])
            @if ($pb?->status === 'final' && $komponenPembimbingLengkap)
                <details class="mt-3"><summary class="small fw-semibold">Rincian nilai dosen pembimbing</summary>
                    <table class="table pk-table mt-2 mb-0"><tbody>
                        @foreach (config('prakti.komponen_penilaian_pembimbing') as $field => $label)
                            <tr><td>{{ $label }}</td><td class="text-end">{{ number_format($pb->{$field}, 2, ',', '.') }}</td></tr>
                        @endforeach
                    </tbody></table>
                    @if ($pb->catatan_teks)<p class="small mt-2 mb-0"><span class="fw-semibold">Catatan:</span> {{ $pb->catatan_teks }}</p>@endif
                </details>
            @elseif ($pb?->status === 'final' && $pb->rincian)
                <details class="mt-3"><summary class="small fw-semibold">Rincian nilai dosen pembimbing</summary>
                    <table class="table pk-table mt-2 mb-0"><tbody>
                        @foreach (config('prakti.kriteria_pembimbing') as $kunci => $k)<tr><td>{{ $k['label'] }} <span class="text-secondary">({{ $k['bobot'] }}%)</span></td><td class="text-end">{{ number_format($pb->rincian[$kunci] ?? 0, 2, ',', '.') }}</td></tr>@endforeach
                    </tbody></table>
                    @if ($pb->catatan_teks)<p class="small mt-2 mb-0"><span class="fw-semibold">Catatan:</span> {{ $pb->catatan_teks }}</p>@endif
                </details>
            @endif
        </section>
        <section class="pk-panel mb-4">
            <h2 class="pk-panel-title mb-1">PDF Penilaian Dosen Pembimbing</h2>
            <p class="small text-secondary mb-3">Dokumen ini terisi otomatis dengan identitas dan nilai dari dosen pembimbing. Berbeda dari template penilaian dosen penguji dan pembimbing lapangan di bawah.</p>
            @if ($penilaianPembimbingSiap)
                <a href="{{ route('mahasiswa.penilaian.dosen-pembimbing.cetak') }}" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="bi bi-printer me-1"></i>Cetak / Simpan PDF Penilaian Dosen Pembimbing</a>
            @elseif (! $laporanOk && $pengajuan->status === 'berjalan')
                <div class="alert alert-secondary mb-0">PDF penilaian tersedia setelah laporan akhir disetujui dosen pembimbing dan admin.</div>
            @elseif ($pb?->status === 'final')
                <div class="alert alert-warning mb-0">Nilai dosen pembimbing sudah ditetapkan dengan format lama. Untuk membuat PDF ini, dosen pembimbing perlu mengisi dan menetapkan ulang tiga komponen pada template resmi.</div>
            @else
                <div class="alert alert-secondary mb-0">PDF tersedia setelah dosen pembimbing menetapkan nilai.</div>
            @endif
            @if ($penilaianPembimbingSiap)
                @if ($dokPembimbing)
                    <div class="d-flex flex-wrap align-items-center gap-2 small mt-3">
                        <span class="fw-semibold">Dokumen bertanda tangan:</span>
                        <x-status :value="$dokPembimbing->status_verifikasi" />
                        <x-berkas :href="route('dokumen.unduh', $dokPembimbing)" :nama="$dokPembimbing->nama_file" :ukuran="$dokPembimbing->ukuran_format" :lihat="true" />
                    </div>
                    @if ($dokPembimbing->catatan)<div class="alert alert-danger mt-2 mb-0">{{ $dokPembimbing->catatan }}</div>@endif
                @endif
                @if (! $dokPembimbing || $dokPembimbing->status_verifikasi === 'revisi')
                    <form method="POST" action="{{ route('mahasiswa.penilaian.dosen-pembimbing.unggah') }}" enctype="multipart/form-data" class="mt-3">
                        @csrf
                        <x-input name="dokumen_pembimbing" label="Unggah PDF yang telah ditandatangani" type="file" accept=".pdf,.jpg,.jpeg,.png" :required="true" hint="PDF, JPG, atau PNG, maksimal 5 MB." />
                        <button class="btn btn-primary" type="submit"><i class="bi bi-upload me-1"></i>Unggah dokumen dosen pembimbing</button>
                    </form>
                @endif
            @endif
        </section>
        <section class="pk-panel">
            <h2 class="pk-panel-title mb-1">Input nilai dosen penguji dan pembimbing lapangan</h2>
            <p class="small text-secondary mb-3">Cetak formulir, minta penilai mengisi dan menandatangani, unggah dokumen terlebih dahulu, lalu masukkan nilai sesuai hardcopy. Status verifikasi setiap dokumen terpisah.</p>
            @if (! $laporanOk && $pengajuan->status === 'berjalan')
                <div class="alert alert-secondary mb-0">Input nilai dibuka setelah laporan akhir Anda disetujui dosen pembimbing dan admin.</div>
            @elseif (! $penilaianPembimbingSiap)
                <div class="alert alert-secondary mb-0">Template penguji dan pembimbing lapangan tersedia setelah dosen pembimbing menetapkan nilai.</div>
            @else
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <a href="{{ route('mahasiswa.penilaian.dosen-penguji.template') }}" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="bi bi-printer me-1"></i>Template Penilaian Dosen Penguji</a>
                    <a href="{{ route('mahasiswa.penilaian.pembimbing-lapangan.template') }}" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="bi bi-printer me-1"></i>Template Penilaian Pembimbing Lapangan</a>
                </div>
                @foreach ([
                    ['jenis' => 'penguji', 'dokumen' => $dokPenguji, 'nama' => $pPenguji?->nama_penilai, 'nilai' => $pPenguji?->nilai, 'status' => $pPenguji?->status,
                        'label' => 'Dosen penguji', 'nama_input' => 'nama_penguji', 'nilai_input' => 'nilai_penguji',
                        'berkas_input' => 'dokumen_penguji', 'route_upload' => 'mahasiswa.penilaian.dosen-penguji.unggah',
                        'route_simpan' => 'mahasiswa.penilaian.dosen-penguji.simpan',
                        'bisa_unggah' => $bisaUnggahPenguji, 'bisa_ubah' => $bisaUbahPenguji],
                    ['jenis' => 'lapangan', 'dokumen' => $dokLapangan, 'nama' => $pLapangan?->nama_penilai ?? $pengajuan->pembimbing_lapangan, 'nilai' => $pLapangan?->nilai, 'status' => $pLapangan?->status,
                        'label' => 'Pembimbing lapangan', 'nama_input' => 'nama_pembimbing_lapangan', 'nilai_input' => 'nilai_lapangan',
                        'berkas_input' => 'dokumen_lapangan', 'route_upload' => 'mahasiswa.penilaian.pembimbing-lapangan.unggah',
                        'route_simpan' => 'mahasiswa.penilaian.pembimbing-lapangan.simpan',
                        'bisa_unggah' => $bisaUnggahLapangan, 'bisa_ubah' => $bisaUbahLapangan],
                ] as $formNilai)
                    <div class="pk-form-section">
                        <h2>{{ $formNilai['label'] }}</h2>
                        @if ($formNilai['dokumen'])
                            <div class="d-flex flex-wrap align-items-center gap-2 small mb-2">
                                <span class="fw-semibold">Dokumen:</span>
                                <x-status :value="$formNilai['dokumen']->status_verifikasi" />
                                <x-berkas :href="route('dokumen.unduh', $formNilai['dokumen'])" :nama="$formNilai['dokumen']->nama_file" :ukuran="$formNilai['dokumen']->ukuran_format" :lihat="true" />
                            </div>
                            @if ($formNilai['dokumen']->catatan)<div class="alert alert-danger py-2">{{ $formNilai['dokumen']->catatan }}</div>@endif
                        @endif
                        @if ($formNilai['bisa_unggah'])
                            <form method="POST" action="{{ route($formNilai['route_upload']) }}" enctype="multipart/form-data" class="mb-3">
                                @csrf
                                <x-input :name="$formNilai['berkas_input']" :label="'Dokumen penilaian '.strtolower($formNilai['label']).' bertanda tangan'" type="file" accept=".pdf,.jpg,.jpeg,.png" :required="true" hint="PDF, JPG, atau PNG, maksimal 5 MB." />
                                <button class="btn btn-primary" type="submit">Unggah dokumen penilaian {{ strtolower($formNilai['label']) }}</button>
                            </form>
                        @endif
                        @if ($formNilai['bisa_ubah'])
                            <form method="POST" action="{{ route($formNilai['route_simpan']) }}">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-8"><x-input :name="$formNilai['nama_input']" label="Nama penilai" :value="$formNilai['nama']" :required="true" /></div>
                                    <div class="col-md-4"><x-input :name="$formNilai['nilai_input']" label="Nilai (0–100)" type="number" step="0.01" min="0" max="100" :value="$formNilai['nilai']" :required="true" /></div>
                                </div>
                                <button class="btn btn-primary" type="submit">Simpan nilai {{ strtolower($formNilai['label']) }}</button>
                            </form>
                        @elseif ($formNilai['dokumen']?->status_verifikasi === 'diverifikasi')
                            <p class="small text-secondary mb-0">Nilai dan dokumen sudah diverifikasi admin.</p>
                        @elseif (! $formNilai['dokumen'])
                            <p class="small text-secondary mb-0">Unggah dokumen bertanda tangan terlebih dahulu untuk memasukkan nilai.</p>
                        @elseif (! $dokumenPenilaianLengkap)
                            <p class="small text-secondary mb-0">Unggah ketiga dokumen bertanda tangan terlebih dahulu sebelum memasukkan nilai.</p>
                        @elseif ($formNilai['dokumen']->status_verifikasi === 'revisi' || $formNilai['status'] === \App\Models\Penilaian::REVISI)
                            <p class="small text-secondary mb-0">Unggah dokumen perbaikan sebelum memasukkan kembali nilai.</p>
                        @elseif ($formNilai['nilai'] !== null)
                            <p class="small text-secondary mb-0">Nilai sudah tersimpan dan menunggu verifikasi dokumen oleh admin.</p>
                        @else
                            <p class="small text-secondary mb-0">Masukkan nilai sesuai dokumen bertanda tangan yang telah diunggah.</p>
                        @endif
                    </div>
                @endforeach
            @endif
        </section>
    @endif
@endsection
