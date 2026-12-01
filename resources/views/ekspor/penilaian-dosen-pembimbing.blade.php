@extends('layouts.cetak')
@section('judul', 'Penilaian Dosen Pembimbing '.$pengajuan->mahasiswa->nama_lengkap)

@php
    $formatNilai = fn ($nilai) => number_format((float) $nilai, 2, ',', '.');
    $nilaiHuruf = \App\Models\Penilaian::predikatPembimbing($penilaian->nilai);
    $periode = $pengajuan->periode;
    $tanggalKpi = $periode
        ? $periode->tanggal_mulai->locale('id')->translatedFormat('d F Y').' s.d. '.$periode->tanggal_selesai->locale('id')->translatedFormat('d F Y')
        : '........................................................';
    $pembimbing = $pengajuan->pembimbing;
@endphp

@section('style')
    <style>
        body { color: #111; font-size: 11pt; line-height: 1.2; }
        .halaman { width: 210mm; min-height: 297mm; margin: 1.5rem auto; padding: 18mm 17mm; }
        .kop-resmi.kop-penilaian { grid-template-columns: 25mm minmax(0, 1fr) 25mm; gap: 5mm; border-bottom: 1px solid #111; padding-bottom: 5px; margin-bottom: 15mm; }
        .kop-penilaian img, .kop-penilaian .kop-resmi-spacer { width: 25mm; height: 25mm; }
        .kop-penilaian .kop-resmi-kementerian { font-size: 9pt; font-weight: 700; }
        .kop-penilaian .kop-resmi-universitas { font-size: 12pt; color: #111; }
        .kop-penilaian .kop-resmi-fakultas { font-size: 10pt; color: #111; }
        .kop-penilaian .kop-resmi-kontak { font-size: 8pt; color: #111; }
        .judul-penilaian { margin: 0 0 5mm; font-size: 15pt; text-align: center; }
        .pembukaan { margin: 0 0 2mm; }
        .identitas { width: 100%; }
        .identitas td { padding: 2mm 0; vertical-align: top; }
        .identitas td:first-child { width: 39%; }
        .identitas td:nth-child(2) { width: 3%; }
        .identitas td:last-child { width: 58%; }
        .garis-titik { min-height: 1em; border-bottom: 1px dotted #222; }
        .kalimat-penilaian { margin: 4mm 0 9mm; }
        .tabel-penilaian { width: 100%; border-collapse: collapse; }
        .tabel-penilaian th, .tabel-penilaian td { border: 1px solid #555; padding: 2.2mm 3mm; }
        .tabel-penilaian thead th { text-align: center; font-weight: 400; }
        .tabel-penilaian tbody th { width: 43%; background: #e2e2e2; text-align: left; font-weight: 400; }
        .tabel-penilaian .nomor { width: 15%; text-align: center; }
        .tabel-penilaian .angka { width: 42%; }
        .tabel-penilaian .akhir th { font-weight: 700; }
        .keterangan-nilai { margin: 2mm 0 0; text-align: right; font-size: 9pt; }
        .ttd-pembimbing { width: 52%; margin: 9mm 0 0 auto; text-align: center; }
        .ttd-pembimbing .ruang-ttd { height: 29mm; }
        .ttd-pembimbing .garis-ttd { border-bottom: 1px solid #111; }
        .ttd-pembimbing .nomor-induk { margin: 1mm 0 0; text-align: left; }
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
    <a href="{{ route('mahasiswa.penilaian.index') }}">Kembali ke penilaian</a>
@endsection

@section('content')
    <h1 class="judul-penilaian">PENILAIAN KERJA PRAKTEK</h1>
    <p class="pembukaan">Pada hari ini :</p>
    <table class="identitas">
        <tr><td>Tanggal</td><td>:</td><td><div class="garis-titik">&nbsp;</div></td></tr>
        <tr><td>Tempat</td><td>:</td><td><div class="garis-titik">&nbsp;</div></td></tr>
    </table>
    <p class="pembukaan">Telah dilangsungkan Seminar Kerja Praktek Industri atas mahasiswa</p>
    <table class="identitas">
        <tr><td>Nama</td><td>:</td><td>{{ $pengajuan->mahasiswa->nama_lengkap }}</td></tr>
        <tr><td>NIM</td><td>:</td><td>{{ $pengajuan->mahasiswa->nim }}</td></tr>
        <tr><td>Tanggal Kerja Praktek Industri</td><td>:</td><td>{{ $tanggalKpi }}</td></tr>
        <tr><td colspan="3" style="padding-top: 6mm"></td></tr>
        <tr><td>Judul Kerja Praktek Industri</td><td>:</td><td><div class="garis-titik">&nbsp;</div></td></tr>
        <tr><td>Tempat Kerja Praktek Industri</td><td>:</td><td>{{ $pengajuan->tempatKpi?->nama_instansi }}{{ $pengajuan->tempatKpi?->kota ? ', '.$pengajuan->tempatKpi->kota : '' }}</td></tr>
        <tr><td>Dosen Pembimbing</td><td>:</td><td>{{ $pembimbing?->nama_lengkap ?? '........................................................' }}</td></tr>
    </table>
    <p class="kalimat-penilaian">Berdasarkan hasil keputusan Pembimbing KPI, mahasiswa tersebut di atas:</p>

    <table class="tabel-penilaian">
        <thead><tr><th colspan="3">Nilai</th></tr></thead>
        <tbody>
            @foreach (config('prakti.komponen_penilaian_pembimbing') as $field => $label)
                <tr>
                    <th>{{ $label }}</th>
                    <td class="nomor">({{ $loop->iteration }})</td>
                    <td class="angka">{{ $formatNilai($penilaian->{$field}) }}</td>
                </tr>
            @endforeach
            <tr class="akhir">
                <th>Nilai Akhir *</th>
                <td class="nomor">(1+2+3)/3</td>
                <td class="angka">{{ $formatNilai($penilaian->nilai) }} / {{ $nilaiHuruf }}</td>
            </tr>
        </tbody>
    </table>
    <p class="keterangan-nilai">* A ≥ 85; A- &gt; 80; B+ ≥ 75; B ≥ 70; B- ≥ 65; C ≥ 50; D ≥ 40; E &lt; 40</p>

    <div class="ttd-pembimbing">
        <div>Dosen Pembimbing KPI,</div>
        <div class="ruang-ttd"></div>
        <div class="garis-ttd"></div>
        <p class="nomor-induk">NIDN/NIP. {{ $pembimbing?->nidn }}</p>
    </div>
@endsection
