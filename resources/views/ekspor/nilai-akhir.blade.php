@extends('layouts.cetak')
@section('judul', 'Nilai akhir KPI '.$pengajuan->mahasiswa->nama_lengkap)

@php
    $n = $pengajuan->nilaiAkhir;
    $f = fn ($v) => number_format((float) $v, 2, ',', '.');
    $pb = $pengajuan->penilaianJenis('dosen_pembimbing');
    $baris = [
        ['Dosen pembimbing', $pengajuan->pembimbing?->nama_lengkap, $n->bobot_dosen_pembimbing, $n->nilai_dosen_pembimbing],
        ['Dosen penguji', $pengajuan->penilaianJenis('dosen_penguji')?->nama_penilai, $n->bobot_dosen_penguji, $n->nilai_dosen_penguji],
        ['Pembimbing lapangan', $pengajuan->penilaianJenis('pembimbing_lapangan')?->nama_penilai, $n->bobot_pembimbing_lapangan, $n->nilai_pembimbing_lapangan],
    ];
    $ttd = config('prakti.penandatangan');
@endphp

@section('style')
    <style>
        body { color: #111; font-size: 11pt; line-height: 1.25; }
        .halaman { width: 210mm; min-height: 297mm; margin: 1.5rem auto; padding: 18mm 17mm; }
        .judul-dokumen { margin: 0 0 8mm; font-size: 15pt; text-align: center; }
        .bagian-judul { margin: 7mm 0 3mm; font-size: 11pt; }
        .identitas td { padding: 1.5mm 0; }
        .identitas td:first-child { width: 30%; }
        .identitas td:nth-child(2) { width: 3%; }
        .identitas td:last-child { width: 67%; }
        .tabel-nilai th, .tabel-nilai td { padding: 2.5mm 2mm; }
        .tabel-nilai th { text-align: center; }
        .tabel-nilai td:nth-child(n+3) { text-align: right; white-space: nowrap; }
        .hasil-akhir { width: 55%; margin: 6mm 0 0 auto; border-collapse: collapse; }
        .hasil-akhir th, .hasil-akhir td { border: 1px solid var(--line); padding: 2.5mm 3mm; }
        .hasil-akhir th { background: #F1F4F8; text-align: left; }
        .hasil-akhir td { text-align: right; font-weight: 700; }
        .ttd { margin-top: 15mm; page-break-inside: avoid; }
        .catatan { page-break-inside: avoid; }
        @page { size: A4; margin: 18mm 17mm; }
        @media print {
            .halaman { width: auto; min-height: auto; margin: 0; padding: 0; }
        }
    </style>
@endsection

@section('kop-resmi')
    @include('partials.kop-resmi')
@endsection

@section('content')
    <h1 class="judul-dokumen">DOKUMEN NILAI AKHIR<br>KERJA PRAKTIK INDUSTRI</h1>
    <table class="identitas">
        <tr><td>Nama mahasiswa</td><td>:</td><td>{{ $pengajuan->mahasiswa->nama_lengkap }}</td></tr>
        <tr><td>NIM</td><td>:</td><td>{{ $pengajuan->mahasiswa->nim }}</td></tr>
        <tr><td>Program studi</td><td>:</td><td>{{ $pengajuan->mahasiswa->program_studi }}, {{ $pengajuan->mahasiswa->fakultas }}</td></tr>
        <tr><td>Instansi</td><td>:</td><td>{{ $pengajuan->nama_instansi }}</td></tr>
        <tr><td>Periode</td><td>:</td><td>{{ $pengajuan->periode->nama_periode }}</td></tr>
    </table>
    <h2 class="bagian-judul">Rincian penilaian</h2>
    <table class="tabel tabel-nilai">
        <thead><tr><th>Komponen penilaian</th><th>Nama penilai</th><th>Bobot</th><th>Nilai</th><th>Nilai terbobot</th></tr></thead>
        <tbody>
        @foreach ($baris as [$k, $nama, $b, $v])
            <tr><td>{{ $k }}</td><td>{{ $nama ?? '-' }}</td><td class="angka">{{ $f($b) }}%</td><td class="angka">{{ $f($v) }}</td><td class="angka">{{ $f($v * $b / 100) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    @if ($pb?->komponenPembimbingLengkap())
        <h2 class="bagian-judul">Rincian nilai dosen pembimbing</h2>
        <table class="tabel">
            <thead><tr><th>Rincian nilai dosen pembimbing</th><th class="angka">Nilai</th></tr></thead>
            <tbody>
            @foreach (config('prakti.komponen_penilaian_pembimbing') as $field => $label)
                <tr><td>{{ $label }}</td><td class="angka">{{ $f($pb->{$field}) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @elseif ($pb?->rincian)
        <h2 class="bagian-judul">Rincian nilai dosen pembimbing</h2>
        <table class="tabel">
            <thead><tr><th>Rincian nilai dosen pembimbing</th><th class="angka">Bobot</th><th class="angka">Nilai</th></tr></thead>
            <tbody>
            @foreach (config('prakti.kriteria_pembimbing') as $kunci => $k)
                <tr><td>{{ $k['label'] }}</td><td class="angka">{{ $k['bobot'] }}%</td><td class="angka">{{ isset($pb->rincian[$kunci]) ? $f($pb->rincian[$kunci]) : '-' }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif
    <table class="hasil-akhir">
        <tr><th>Nilai akhir</th><td>{{ $f($n->nilai_akhir) }}</td></tr>
        <tr><th>Predikat</th><td>{{ $n->predikat }}</td></tr>
    </table>
    <div class="ttd" style="--kolom: {{ count($ttd) }}">
        @foreach ($ttd as $t)
            <div>{{ $t['jabatan'] }}<div class="ruang"></div><div class="nama">{{ ($t['dari_pembimbing'] ?? false) ? ($pengajuan->pembimbing?->nama_lengkap ?? '....................................') : $t['nama'] }}</div></div>
        @endforeach
    </div>
    <p class="catatan">Nilai akhir dihitung otomatis oleh PrakTI pada {{ $n->tanggal_hitung->translatedFormat('d F Y') }}. Setelah ditandatangani, unggah kembali dokumen ini melalui menu Rekapitulasi nilai.</p>
@endsection
