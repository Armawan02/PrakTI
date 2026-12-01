<?php

/*
| Pengaturan khusus PrakTI.
| Nilai di bawah adalah asumsi awal karena SRS tidak menyebutkan angka pastinya.
| Sesuaikan dengan pedoman KPI program studi, lalu jalankan: php artisan config:clear
*/
return [

    // Informasi dokumen persyaratan yang ditampilkan sebelum mahasiswa mengirim pengajuan (NFR-05)
    'persyaratan_pengajuan' => [
        'Dokumen persyaratan KPI digabung dalam satu berkas PDF (misalnya KHS/transkrip dan surat keterangan aktif kuliah), maksimal 5 MB.',
        'Proposal KPI (opsional) dalam format PDF atau Word, maksimal 5 MB.',
    ],

    // Bobot nilai akhir (FR-19). Total harus 100.
    'bobot_nilai_akhir' => [
        'pembimbing' => 40,
        'penguji' => 30,
        'lapangan' => 30,
    ],

    // Template penilaian Dosen Pembimbing (FR-17). Total bobot harus 100.
    'kriteria_pembimbing' => [
        'sikap' => ['label' => 'Sikap dan kedisiplinan selama bimbingan', 'bobot' => 20],
        'logbook' => ['label' => 'Kelengkapan dan kualitas logbook', 'bobot' => 20],
        'laporan' => ['label' => 'Isi dan penulisan laporan KPI', 'bobot' => 40],
        'penguasaan' => ['label' => 'Penguasaan pekerjaan dan materi KPI', 'bobot' => 20],
    ],

    'komponen_penilaian_pembimbing' => [
        'nilai_pelaksanaan_kpi' => 'Nilai Pelaksanaan KPI',
        'nilai_laporan' => 'Nilai Laporan',
        'nilai_presentasi' => 'Nilai Presentasi',
    ],

    // Aturan konversi nilai ke huruf, urut dari batas tertinggi.
    'skala_huruf' => [
        ['batas' => 85, 'operator' => '>=', 'huruf' => 'A'],
        ['batas' => 80, 'operator' => '>', 'huruf' => 'A-'],
        ['batas' => 75, 'operator' => '>=', 'huruf' => 'B+'],
        ['batas' => 70, 'operator' => '>=', 'huruf' => 'B'],
        ['batas' => 65, 'operator' => '>=', 'huruf' => 'B-'],
        ['batas' => 50, 'operator' => '>=', 'huruf' => 'C'],
        ['batas' => 40, 'operator' => '>=', 'huruf' => 'D'],
        ['batas' => 0, 'operator' => '>=', 'huruf' => 'E'],
    ],

    // Penandatangan pada dokumen nilai akhir
    'penandatangan' => [
        ['jabatan' => 'Dosen Pembimbing', 'dari_pembimbing' => true],
        ['jabatan' => 'Koordinator KPI', 'nama' => '....................................'],
        ['jabatan' => 'Ketua Program Studi Informatika', 'nama' => '....................................'],
    ],

    'nama_prodi' => 'Program Studi Informatika',

    // Nilai bawaan saat registrasi (SDD Tabel 3.2 dan 3.3)
    'program_studi' => 'Informatika',
    'fakultas' => 'Fakultas Teknik',

    // Pilihan jenis instansi tempat KPI (SDD Tabel 3.4)
    'jenis_instansi' => ['Instansi pemerintah', 'Perusahaan swasta', 'BUMN/BUMD', 'Startup', 'Lembaga pendidikan', 'Lainnya'],
];
