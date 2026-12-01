@extends('layouts.cetak')
@section('judul', 'Template Penilaian Pembimbing Lapangan '.$pengajuan->mahasiswa->nama_lengkap)

@php
    $periode = $pengajuan->periode;
    $tanggalKpi = $periode
        ? $periode->tanggal_mulai->locale('id')->translatedFormat('d F Y').' s.d. '.$periode->tanggal_selesai->locale('id')->translatedFormat('d F Y')
        : '........................................................';
    $namaPenilai = $pengajuan->pembimbing_lapangan;
@endphp

@section('style')
    <style>
        body { color: #111; font-size: 11pt; line-height: 1.35; }
        .halaman { width: 210mm; min-height: 297mm; margin: 1.5rem auto; padding: 25mm 25mm 20mm; }
        .kop-industri { margin: 15mm 0 0; border-bottom: 1px solid #111; padding-bottom: 4mm; text-align: center; font-weight: 700; }
        .judul-lapangan { margin: 0 0 10mm; text-align: center; font-size: 13pt; }
        .identitas-lapangan { width: 100%; margin: 0 0 7mm; }
        .identitas-lapangan td { padding: 1.5mm 0; vertical-align: top; }
        .identitas-lapangan td:first-child { width: 42%; }
        .identitas-lapangan td:nth-child(2) { width: 3%; }
        .identitas-lapangan td:last-child { width: 55%; }
        .garis-titik { min-height: 1em; border-bottom: 1px dotted #222; }
        .paragraf-lapangan { margin: 7mm 0 3mm; text-align: justify; }
        .tabel-lapangan { width: 100%; border-collapse: collapse; }
        .tabel-lapangan th, .tabel-lapangan td { border: 1px solid #555; padding: 2mm; text-align: center; }
        .tabel-lapangan th:first-child, .tabel-lapangan td:first-child { width: 35%; text-align: left; }
        .tabel-lapangan .opsi { white-space: nowrap; letter-spacing: .04em; }
        .keterangan-nilai { margin: 2mm 0; text-align: center; font-size: 9pt; }
        .ttd-lapangan { width: 58%; margin: 5mm 0 0 auto; }
        .ttd-lapangan td { padding: 1mm 0; }
        .ttd-lapangan td:first-child { width: 28%; }
        .ttd-lapangan td:nth-child(2) { width: 4%; }
        .ttd-lapangan td:last-child { width: 68%; }
        .ruang-ttd { height: 24mm; text-align: center; }
        .catatan-kop { margin-top: 8mm; }
        @page { size: A4; margin: 20mm 25mm; }
        @media print {
            .halaman { width: auto; min-height: auto; margin: 0; padding: 0; }
        }
    </style>
@endsection

@section('aksi-kembali')
    <a href="{{ route('mahasiswa.penilaian.index') }}">Kembali ke penilaian</a>
@endsection

@section('content')
    <div class="kop-industri">*GUNAKAN KOP INDUSTRI</div>
    <h1 class="judul-lapangan">PENILAIAN PELAKSANAAN KERJA PRAKTEK</h1>
    <p>Mohon diisi dan dilingkari seperlunya,</p>
    <table class="identitas-lapangan">
        <tr><td>Nama</td><td>:</td><td>{{ $pengajuan->mahasiswa->nama_lengkap }}</td></tr>
        <tr><td>NIM</td><td>:</td><td>{{ $pengajuan->mahasiswa->nim }}</td></tr>
        <tr><td>Tempat Kerja Praktek Industri</td><td>:</td><td>{{ $pengajuan->nama_instansi }}</td></tr>
        <tr><td>Tanggal Kerja Praktek Industri</td><td>:</td><td>{{ $tanggalKpi }}</td></tr>
        <tr><td>Topik Kerja Praktek Industri</td><td>:</td><td><div class="garis-titik">&nbsp;</div><div class="garis-titik">&nbsp;</div></td></tr>
    </table>
    <p class="paragraf-lapangan">Berdasarkan performansi mahasiswa tersebut selama pelaksanaan Kerja Praktek diberikan nilai sebagai berikut:</p>

    <table class="tabel-lapangan">
        <tbody>
            @foreach (['Sikap', 'Kerajinan', 'Prestasi'] as $label)
                <tr>
                    <td>{{ $label }}</td>
                    <td>( {{ $loop->iteration }} )</td>
                    <td class="opsi">50&nbsp;&nbsp;60&nbsp;&nbsp;65&nbsp;&nbsp;70&nbsp;&nbsp;75&nbsp;&nbsp;80&nbsp;&nbsp;85&nbsp;&nbsp;90&nbsp;&nbsp;100</td>
                </tr>
            @endforeach
            <tr><td>Nilai Rata-Rata (1 + 2 + 3) / 3</td><td colspan="2">&nbsp;</td></tr>
            <tr><td>Nilai Akhir</td><td colspan="2">&nbsp;</td></tr>
        </tbody>
    </table>
    <p class="keterangan-nilai">* A ≥ 85; A- &gt; 80; B+ ≥ 75; B ≥ 70; B- ≥ 65; C ≥ 50; D ≥ 40; E &lt; 40</p>

    <table class="ttd-lapangan">
        <tr><td>Tanggal</td><td>:</td><td><div class="garis-titik">&nbsp;</div></td></tr>
        <tr><td>Nama Penilai</td><td>:</td><td>{{ $namaPenilai ?: '........................................................' }}</td></tr>
        <tr><td>Jabatan</td><td>:</td><td><div class="garis-titik">Pembimbing Lapangan</div></td></tr>
        <tr><td colspan="3" class="ruang-ttd">( tanda tangan dan cap perusahaan )</td></tr>
    </table>
    <p class="catatan-kop">*Gunakan KOP Industri</p>
@endsection
