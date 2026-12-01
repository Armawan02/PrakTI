@extends('layouts.cetak')
@section('judul', 'Rekapitulasi Penilaian KP '.$pengajuan->mahasiswa->nama_lengkap)

@php
    $nilaiAkhir = $pengajuan->nilaiAkhir;
    $penilaianPenguji = $pengajuan->penilaianJenis(\App\Models\Penilaian::PENGUJI);
    $penilaianLapangan = $pengajuan->penilaianJenis(\App\Models\Penilaian::LAPANGAN);
    $pembimbing = $pengajuan->pembimbing;
    $formatNilai = fn ($nilai) => number_format((float) $nilai, 2, ',', '.');
@endphp

@section('style')
    <style>
        body { color: #111; font-size: 10.5pt; line-height: 1.2; }
        .halaman { width: 210mm; min-height: 297mm; margin: 1.5rem auto; padding: 18mm 17mm; }
        .kop-resmi.kop-penilaian { grid-template-columns: 25mm minmax(0, 1fr) 25mm; gap: 5mm; border-bottom: 1px solid #111; padding-bottom: 5px; margin-bottom: 8mm; }
        .kop-penilaian img, .kop-penilaian .kop-resmi-spacer { width: 25mm; height: 25mm; }
        .kop-penilaian .kop-resmi-kementerian { font-size: 9pt; font-weight: 700; }
        .kop-penilaian .kop-resmi-universitas { font-size: 12pt; color: #111; }
        .kop-penilaian .kop-resmi-fakultas { font-size: 10pt; color: #111; }
        .kop-penilaian .kop-resmi-kontak { font-size: 8pt; color: #111; }
        .judul-rekap { margin: 0 0 8mm; text-align: center; font-size: 14pt; }
        .identitas-rekap { width: 100%; margin-bottom: 5mm; }
        .identitas-rekap td { padding: 1.5mm 0; vertical-align: top; }
        .identitas-rekap td:first-child { width: 26%; }
        .identitas-rekap td:nth-child(2) { width: 3%; }
        .identitas-rekap td:last-child { width: 71%; }
        .garis-titik { min-height: 1em; border-bottom: 1px dotted #222; }
        .tabel-rekap { width: 100%; border-collapse: collapse; margin: 3mm 0 7mm; }
        .tabel-rekap th, .tabel-rekap td { border: 1px solid #555; padding: 2mm 1.5mm; text-align: center; vertical-align: middle; }
        .tabel-rekap th { font-weight: 700; }
        .tabel-rekap .nomor { width: 6%; }
        .tabel-rekap .nim { width: 13%; }
        .tabel-rekap .nama { width: 17%; }
        .tabel-rekap .pembimbing-lapangan { width: 16%; }
        .tabel-rekap .pembimbing { width: 16%; }
        .tabel-rekap .penguji { width: 13%; }
        .tabel-rekap .rata-rata { width: 10%; }
        .tabel-rekap .huruf { width: 9%; }
        .konversi-nilai { margin: 4mm 0 0 12mm; }
        .konversi-nilai h2 { margin: 0 0 2mm; font-size: 11pt; }
        .ttd-rekap { width: 42%; margin: 8mm 0 0 auto; text-align: center; }
        .ttd-rekap .ruang-ttd { height: 25mm; }
        .ttd-rekap .nama { font-weight: 700; text-decoration: underline; }
        @page { size: A4; margin: 18mm 17mm; }
        @media print {
            .halaman { width: auto; min-height: auto; margin: 0; padding: 0; }
        }
    </style>
@endsection

@section('kop-resmi')
    @include('ekspor.partials.kop-penilaian')
@endsection

@section('aksi-kembali')
    <a href="{{ route('mahasiswa.nilai.index') }}">Kembali ke rekapitulasi</a>
@endsection

@section('content')
    <h1 class="judul-rekap">REKAPITULASI PENILAIAN KERJA PRAKTEK INDUSTRI<br>PROGRAM STUDI INFORMATIKA</h1>
    <table class="identitas-rekap">
        <tr><td>Judul KPI</td><td>:</td><td><div class="garis-titik">&nbsp;</div></td></tr>
        <tr><td>Hari/Tanggal Seminar</td><td>:</td><td><div class="garis-titik">&nbsp;</div></td></tr>
        <tr><td>Pembimbing Lapangan</td><td>:</td><td>{{ $penilaianLapangan?->nama_penilai ?? $pengajuan->pembimbing_lapangan }}</td></tr>
        <tr><td>Dosen Pembimbing</td><td>:</td><td>{{ $pembimbing?->nama_lengkap ?? '........................................................' }}</td></tr>
        <tr><td>Dosen Penguji</td><td>:</td><td>{{ $penilaianPenguji?->nama_penilai ?? '........................................................' }}</td></tr>
    </table>
    <p>Hasil Rekapitulasi Penilaian Seminar KPI:</p>

    <table class="tabel-rekap">
        <thead>
            <tr>
                <th rowspan="2" class="nomor">NO</th>
                <th rowspan="2" class="nim">NIM</th>
                <th rowspan="2" class="nama">NAMA</th>
                <th colspan="5">NILAI</th>
            </tr>
            <tr>
                <th class="pembimbing-lapangan">Pembimbing<br>Lapangan</th>
                <th class="pembimbing">Dosen<br>Pembimbing</th>
                <th class="penguji">Dosen<br>Penguji</th>
                <th class="rata-rata">Rata-rata</th>
                <th class="huruf">Huruf</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>{{ $pengajuan->mahasiswa->nim }}</td>
                <td>{{ $pengajuan->mahasiswa->nama_lengkap }}</td>
                <td>{{ $formatNilai($nilaiAkhir->nilai_pembimbing_lapangan) }}</td>
                <td>{{ $formatNilai($nilaiAkhir->nilai_dosen_pembimbing) }}</td>
                <td>{{ $formatNilai($nilaiAkhir->nilai_dosen_penguji) }}</td>
                <td>{{ $formatNilai($nilaiAkhir->nilai_akhir) }}</td>
                <td>{{ \App\Models\Penilaian::predikat($nilaiAkhir->nilai_akhir) }}</td>
            </tr>
        </tbody>
    </table>

    <section class="konversi-nilai">
        <h2>KONVERSI NILAI:</h2>
        <div>≥ 85 : A</div>
        <div>&gt; 80 : A-</div>
        <div>≥ 75 : B+</div>
        <div>≥ 70 : B</div>
        <div>≥ 65 : B-</div>
        <div>≥ 50 : C</div>
        <div>≥ 40 : D</div>
        <div>&lt; 40 : E</div>
    </section>

    <div class="ttd-rekap">
        <div>Dosen Pembimbing</div>
        <div class="ruang-ttd"></div>
        <div class="nama">{{ $pembimbing?->nama_lengkap ?? 'NAMA & GELAR' }}</div>
        <div>NIP. / NIDN. {{ $pembimbing?->nidn }}</div>
    </div>
@endsection
