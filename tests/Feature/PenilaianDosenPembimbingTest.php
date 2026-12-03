<?php

namespace Tests\Feature;

use App\Models\AnggotaKelompok;
use App\Models\DosenPembimbing;
use App\Models\DokumenKpi;
use App\Models\KelompokKpi;
use App\Models\LaporanKpi;
use App\Models\Mahasiswa;
use App\Models\NilaiAkhir;
use App\Models\PenempatanDosen;
use App\Models\PengajuanKpi;
use App\Models\Penilaian;
use App\Models\PeriodeKpi;
use App\Models\TempatKpi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PenilaianDosenPembimbingTest extends TestCase
{
    use RefreshDatabase;

    public function test_supervisor_can_set_three_components_and_student_can_export_the_template(): void
    {
        [$student, $supervisor, $pengajuan] = $this->createAssignedStudent();
        foreach ([
            [Penilaian::PENGUJI, 90],
            [Penilaian::LAPANGAN, 80],
        ] as [$jenis, $nilai]) {
            Penilaian::query()->create([
                'mahasiswa_id' => $pengajuan->mahasiswa_id,
                'jenis_penilaian' => $jenis,
                'nilai' => $nilai,
                'tanggal_penilaian' => today(),
                'status' => Penilaian::DIINPUT,
            ]);
        }

        $this->actingAs($supervisor)->put(route('pembimbing.penilaian.update', $pengajuan), [
            'aksi' => 'tetapkan',
            'nilai_pelaksanaan_kpi' => 85,
            'nilai_laporan' => 80,
            'nilai_presentasi' => 60,
        ])->assertRedirect(route('pembimbing.penilaian.index'));

        $penilaian = Penilaian::query()
            ->where('mahasiswa_id', $pengajuan->mahasiswa_id)
            ->where('jenis_penilaian', Penilaian::PEMBIMBING)
            ->firstOrFail();

        $this->assertSame(85.0, $penilaian->nilai_pelaksanaan_kpi);
        $this->assertSame(80.0, $penilaian->nilai_laporan);
        $this->assertSame(60.0, $penilaian->nilai_presentasi);
        $this->assertSame(75.0, $penilaian->nilai);
        $this->assertSame(Penilaian::FINAL, $penilaian->status);
        $this->assertDatabaseHas('nilai_akhir', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'nilai_dosen_pembimbing' => 75,
            'nilai_akhir' => 81,
            'predikat' => 'A-',
        ]);

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.index'))
            ->assertOk()
            ->assertSeeText('PDF Penilaian Dosen Pembimbing')
            ->assertSeeText('Cetak / Simpan PDF Penilaian Dosen Pembimbing')
            ->assertSee(route('mahasiswa.penilaian.dosen-pembimbing.cetak'));

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.dosen-pembimbing.cetak'))
            ->assertOk()
            ->assertViewIs('ekspor.penilaian-dosen-pembimbing')
            ->assertSeeText('Nama')
            ->assertSeeText('Nadia Pratama')
            ->assertSeeText('2026001')
            ->assertSeeText('Nilai Pelaksanaan KPI')
            ->assertSeeText('85,00')
            ->assertSeeText('75,00')
            ->assertSeeText('B+')
            ->assertSeeText('Dosen Pembimbing KPI');
    }

    public function test_supervisor_cannot_save_component_values_outside_zero_to_one_hundred(): void
    {
        [, $supervisor, $pengajuan] = $this->createAssignedStudent();

        $this->actingAs($supervisor)
            ->from(route('pembimbing.penilaian.edit', $pengajuan))
            ->put(route('pembimbing.penilaian.update', $pengajuan), [
                'aksi' => 'draf',
                'nilai_pelaksanaan_kpi' => 80,
                'nilai_laporan' => 70,
                'nilai_presentasi' => 101,
            ])
            ->assertRedirect(route('pembimbing.penilaian.edit', $pengajuan))
            ->assertSessionHasErrors('nilai_presentasi');

        $this->assertDatabaseMissing('penilaian', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PEMBIMBING,
        ]);
    }

    public function test_supervisor_can_replace_a_legacy_final_score_without_template_components(): void
    {
        [$student, $supervisor, $pengajuan] = $this->createAssignedStudent();
        Penilaian::query()->create([
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PEMBIMBING,
            'nilai' => 75,
            'catatan' => Penilaian::bungkusCatatan(['rincian' => ['sikap' => 75]]),
            'tanggal_penilaian' => today(),
            'status' => Penilaian::FINAL,
        ]);

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.index'))
            ->assertOk()
            ->assertSeeText('Nilai dosen pembimbing sudah ditetapkan dengan format lama.')
            ->assertDontSeeText('Cetak / Simpan PDF Penilaian Dosen Pembimbing');

        $this->actingAs($supervisor)
            ->get(route('pembimbing.penilaian.index'))
            ->assertOk()
            ->assertSeeText('Sesuaikan penilaian');

        $this->actingAs($supervisor)->put(route('pembimbing.penilaian.update', $pengajuan), [
            'aksi' => 'tetapkan',
            'nilai_pelaksanaan_kpi' => 90,
            'nilai_laporan' => 80,
            'nilai_presentasi' => 70,
        ])->assertRedirect(route('pembimbing.penilaian.index'));

        $penilaian = Penilaian::query()
            ->where('mahasiswa_id', $pengajuan->mahasiswa_id)
            ->where('jenis_penilaian', Penilaian::PEMBIMBING)
            ->firstOrFail();

        $this->assertSame(80.0, $penilaian->nilai);
        $this->assertSame(90.0, $penilaian->nilai_pelaksanaan_kpi);
        $this->assertSame(Penilaian::FINAL, $penilaian->status);

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.index'))
            ->assertOk()
            ->assertSeeText('Cetak / Simpan PDF Penilaian Dosen Pembimbing');
    }

    public function test_different_supervisor_cannot_score_another_supervisors_student(): void
    {
        [, , $pengajuan] = $this->createAssignedStudent();
        $otherSupervisor = $this->createUser(User::PEMBIMBING, 'other-supervisor');
        DosenPembimbing::query()->create([
            'user_id' => $otherSupervisor->id,
            'nidn' => '1987654321',
            'nama_lengkap' => 'Dosen Lain',
            'email' => $otherSupervisor->email,
            'program_studi' => 'Informatika',
        ]);

        $this->actingAs($otherSupervisor)
            ->put(route('pembimbing.penilaian.update', $pengajuan), [
                'aksi' => 'tetapkan',
                'nilai_pelaksanaan_kpi' => 80,
                'nilai_laporan' => 80,
                'nilai_presentasi' => 80,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('penilaian', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PEMBIMBING,
        ]);
    }

    public function test_student_cannot_export_a_draft_supervisor_assessment(): void
    {
        [$student, , $pengajuan] = $this->createAssignedStudent();
        Penilaian::query()->create([
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PEMBIMBING,
            'nilai' => 75,
            'nilai_pelaksanaan_kpi' => 80,
            'nilai_laporan' => 70,
            'nilai_presentasi' => 75,
            'tanggal_penilaian' => today(),
            'status' => Penilaian::DRAF,
        ]);

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.dosen-pembimbing.cetak'))
            ->assertNotFound();
    }

    public function test_student_can_open_separate_external_templates_with_prefilled_identity(): void
    {
        [$student, $supervisor, $pengajuan] = $this->createAssignedStudent();
        $this->actingAs($supervisor)->put(route('pembimbing.penilaian.update', $pengajuan), [
            'aksi' => 'tetapkan',
            'nilai_pelaksanaan_kpi' => 85,
            'nilai_laporan' => 80,
            'nilai_presentasi' => 60,
        ])->assertRedirect(route('pembimbing.penilaian.index'));

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.index'))
            ->assertOk()
            ->assertSee('name="dokumen_penguji"', false)
            ->assertSee('name="dokumen_lapangan"', false)
            ->assertSeeText('Dokumen penilaian dosen penguji bertanda tangan')
            ->assertSeeText('Dokumen penilaian pembimbing lapangan bertanda tangan')
            ->assertSeeText('Unggah dokumen penilaian dosen penguji')
            ->assertSeeText('Unggah dokumen penilaian pembimbing lapangan')
            ->assertDontSee('target="_blank"', false);

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.dosen-penguji.template'))
            ->assertOk()
            ->assertViewIs('ekspor.template-penilaian-penguji')
            ->assertSeeText('BERITA ACARA SEMINAR KERJA PRAKTEK')
            ->assertSeeText('Nadia Pratama')
            ->assertSeeText('2026001');

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.pembimbing-lapangan.template'))
            ->assertOk()
            ->assertViewIs('ekspor.template-penilaian-lapangan')
            ->assertSeeText('GUNAKAN KOP INDUSTRI')
            ->assertSeeText('PT Contoh')
            ->assertSeeText('Nadia Pratama')
            ->assertSeeText('2026001');
    }

    public function test_student_can_upload_each_signed_assessment_separately_and_export_recap(): void
    {
        Storage::fake('local');
        [$student, $supervisor, $pengajuan] = $this->createAssignedStudent();

        $this->actingAs($supervisor)->put(route('pembimbing.penilaian.update', $pengajuan), [
            'aksi' => 'tetapkan',
            'nilai_pelaksanaan_kpi' => 85,
            'nilai_laporan' => 80,
            'nilai_presentasi' => 60,
        ])->assertRedirect(route('pembimbing.penilaian.index'));

        $this->actingAs($student)->post(route('mahasiswa.penilaian.dosen-penguji.unggah'), [
            'dokumen_penguji' => UploadedFile::fake()->create('penilaian-penguji.pdf', 1, 'application/pdf'),
        ])->assertRedirect();

        $this->assertDatabaseHas('dokumen_kpi', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_dokumen' => 'penilaian_penguji',
            'status_verifikasi' => DokumenKpi::MENUNGGU,
        ]);
        $this->assertDatabaseMissing('penilaian', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PENGUJI,
        ]);
        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.index'))
            ->assertOk()
            ->assertDontSee('name="nilai_penguji"', false);

        $this->actingAs($student)->post(route('mahasiswa.penilaian.dosen-penguji.simpan'), [
            'nama_penguji' => 'Dosen Penguji',
            'nilai_penguji' => 90,
        ])->assertForbidden();

        $this->actingAs($student)->post(route('mahasiswa.penilaian.pembimbing-lapangan.unggah'), [
            'dokumen_lapangan' => UploadedFile::fake()->create('penilaian-lapangan.pdf', 1, 'application/pdf'),
        ])->assertRedirect();
        $this->actingAs($student)->post(route('mahasiswa.penilaian.dosen-pembimbing.unggah'), [
            'dokumen_pembimbing' => UploadedFile::fake()->create('penilaian-pembimbing.pdf', 1, 'application/pdf'),
        ])->assertRedirect();

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.index'))
            ->assertOk()
            ->assertSee('name="nilai_penguji"', false)
            ->assertSee('name="nilai_lapangan"', false);

        $this->assertDatabaseMissing('nilai_akhir', ['mahasiswa_id' => $pengajuan->mahasiswa_id]);
        $this->actingAs($student)
            ->get('/mahasiswa/rekapitulasi-nilai/cetak')
            ->assertNotFound();

        $admin = $this->createUser(User::ADMIN, 'admin');
        $dokumenPenguji = DokumenKpi::query()
            ->where('mahasiswa_id', $pengajuan->mahasiswa_id)
            ->where('jenis_dokumen', 'penilaian_penguji')
            ->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.verifikasi.update', $dokumenPenguji), ['keputusan' => DokumenKpi::DIVERIFIKASI])
            ->assertRedirect()
            ->assertSessionHas('gagal');
        $this->assertDatabaseHas('dokumen_kpi', [
            'id' => $dokumenPenguji->id,
            'status_verifikasi' => DokumenKpi::MENUNGGU,
        ]);

        $this->actingAs($student)->post(route('mahasiswa.penilaian.dosen-penguji.simpan'), [
            'nama_penguji' => 'Dosen Penguji',
            'nilai_penguji' => 90,
        ])->assertRedirect();
        $this->assertDatabaseHas('penilaian', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PENGUJI,
            'nilai' => 90,
            'status' => Penilaian::DIINPUT,
        ]);

        $this->actingAs($student)->post(route('mahasiswa.penilaian.pembimbing-lapangan.simpan'), [
            'nama_pembimbing_lapangan' => 'Pembimbing Lapangan',
            'nilai_lapangan' => 80,
        ])->assertRedirect();

        $this->assertDatabaseHas('nilai_akhir', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'nilai_akhir' => 81,
            'predikat' => 'A-',
        ]);

        $this->actingAs($student)
            ->get(route('mahasiswa.nilai.index'))
            ->assertOk()
            ->assertSee(route('ekspor.nilai-akhir', $pengajuan))
            ->assertDontSeeText('Cetak / Simpan PDF Rekapitulasi Penilaian KP')
            ->assertDontSee('target="_blank"', false);

        $this->actingAs($student)
            ->get(route('ekspor.nilai-akhir', $pengajuan))
            ->assertOk()
            ->assertViewIs('ekspor.nilai-akhir')
            ->assertSeeText('Nadia Pratama')
            ->assertSeeText('2026001')
            ->assertSeeText('81,00')
            ->assertSeeText('A-')
            ->assertSeeText('KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI')
            ->assertSeeText('Rincian penilaian');

        $dokumen = DokumenKpi::query()->where('mahasiswa_id', $pengajuan->mahasiswa_id)->get();
        $this->assertCount(3, $dokumen);

        foreach ($dokumen as $item) {
            $this->actingAs($admin)
                ->patch(route('admin.verifikasi.update', $item), ['keputusan' => DokumenKpi::DIVERIFIKASI])
                ->assertRedirect();
        }

        $this->assertDatabaseHas('dokumen_kpi', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_dokumen' => 'penilaian_pembimbing',
            'status_verifikasi' => DokumenKpi::DIVERIFIKASI,
        ]);
        $this->assertDatabaseHas('penilaian', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PEMBIMBING,
            'status' => Penilaian::FINAL,
        ]);
        $this->assertSame(NilaiAkhir::DIHITUNG, $pengajuan->nilaiAkhir()->first()?->status);
    }

    public function test_admin_revision_requires_signed_document_reupload_before_external_score_can_be_updated(): void
    {
        Storage::fake('local');
        [$student, $supervisor, $pengajuan] = $this->createAssignedStudent();

        $this->actingAs($supervisor)->put(route('pembimbing.penilaian.update', $pengajuan), [
            'aksi' => 'tetapkan',
            'nilai_pelaksanaan_kpi' => 85,
            'nilai_laporan' => 80,
            'nilai_presentasi' => 60,
        ])->assertRedirect(route('pembimbing.penilaian.index'));

        foreach ([
            ['penilaian_penguji', 'mahasiswa.penilaian.dosen-penguji.unggah', 'dokumen_penguji', 'penguji.pdf'],
            ['penilaian_lapangan', 'mahasiswa.penilaian.pembimbing-lapangan.unggah', 'dokumen_lapangan', 'lapangan.pdf'],
            ['penilaian_pembimbing', 'mahasiswa.penilaian.dosen-pembimbing.unggah', 'dokumen_pembimbing', 'pembimbing.pdf'],
        ] as [, $route, $field, $filename]) {
            $this->actingAs($student)->post(route($route), [
                $field => UploadedFile::fake()->create($filename, 1, 'application/pdf'),
            ])->assertRedirect();
        }

        $this->actingAs($student)->post(route('mahasiswa.penilaian.dosen-penguji.simpan'), [
            'nama_penguji' => 'Dosen Penguji',
            'nilai_penguji' => 90,
        ])->assertRedirect();

        $this->actingAs($student)->post(route('mahasiswa.penilaian.pembimbing-lapangan.simpan'), [
            'nama_pembimbing_lapangan' => 'Pembimbing Lapangan',
            'nilai_lapangan' => 80,
        ])->assertRedirect();
        $this->assertDatabaseHas('nilai_akhir', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'nilai_akhir' => 81,
        ]);

        $admin = $this->createUser(User::ADMIN, 'admin');
        $dokumenPenguji = DokumenKpi::query()
            ->where('mahasiswa_id', $pengajuan->mahasiswa_id)
            ->where('jenis_dokumen', 'penilaian_penguji')
            ->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.verifikasi.update', $dokumenPenguji), [
                'keputusan' => DokumenKpi::REVISI,
                'catatan' => 'Unggah ulang dokumen yang ditandatangani.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('penilaian', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PENGUJI,
            'status' => Penilaian::REVISI,
        ]);
        $this->assertDatabaseMissing('nilai_akhir', ['mahasiswa_id' => $pengajuan->mahasiswa_id]);

        $this->actingAs($student)->post(route('mahasiswa.penilaian.dosen-penguji.simpan'), [
            'nama_penguji' => 'Dosen Penguji',
            'nilai_penguji' => 92,
        ])->assertForbidden();

        $this->actingAs($student)->post(route('mahasiswa.penilaian.dosen-penguji.unggah'), [
            'dokumen_penguji' => UploadedFile::fake()->create('penilaian-penguji-revisi.pdf', 1, 'application/pdf'),
        ])->assertRedirect();

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.index'))
            ->assertOk()
            ->assertSee('name="nilai_penguji"', false);

        $dokumenPengujiRevisi = DokumenKpi::query()
            ->where('mahasiswa_id', $pengajuan->mahasiswa_id)
            ->where('jenis_dokumen', 'penilaian_penguji')
            ->latest('id')
            ->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.verifikasi.update', $dokumenPengujiRevisi), ['keputusan' => DokumenKpi::DIVERIFIKASI])
            ->assertRedirect()
            ->assertSessionHas('gagal');

        $this->actingAs($student)->post(route('mahasiswa.penilaian.dosen-penguji.simpan'), [
            'nama_penguji' => 'Dosen Penguji',
            'nilai_penguji' => 92,
        ])->assertRedirect();

        $this->assertDatabaseHas('penilaian', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PENGUJI,
            'nilai' => 92,
            'status' => Penilaian::DIINPUT,
        ]);
        $this->assertDatabaseHas('nilai_akhir', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'nilai_akhir' => 81.6,
        ]);
        $this->actingAs($student)
            ->get(route('ekspor.nilai-akhir', $pengajuan))
            ->assertOk()
            ->assertSeeText('81,60');
        $this->assertDatabaseHas('dokumen_kpi', [
            'id' => $dokumenPengujiRevisi->id,
            'status_verifikasi' => DokumenKpi::MENUNGGU,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.verifikasi.update', $dokumenPengujiRevisi), ['keputusan' => DokumenKpi::DIVERIFIKASI])
            ->assertRedirect();
        $this->assertDatabaseHas('penilaian', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PENGUJI,
            'status' => Penilaian::DIVERIFIKASI,
        ]);
    }

    public function test_student_can_reenter_a_revised_score_without_reuploading_other_assessments(): void
    {
        Storage::fake('local');
        [$student, $supervisor, $pengajuan] = $this->createAssignedStudent();

        $this->actingAs($supervisor)->put(route('pembimbing.penilaian.update', $pengajuan), [
            'aksi' => 'tetapkan',
            'nilai_pelaksanaan_kpi' => 85,
            'nilai_laporan' => 80,
            'nilai_presentasi' => 60,
        ])->assertRedirect(route('pembimbing.penilaian.index'));

        Penilaian::query()->create([
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PENGUJI,
            'nilai' => 90,
            'tanggal_penilaian' => today(),
            'status' => Penilaian::DIINPUT,
        ]);
        $this->actingAs($student)->post(route('mahasiswa.penilaian.dosen-penguji.unggah'), [
            'dokumen_penguji' => UploadedFile::fake()->create('penilaian-penguji.pdf', 1, 'application/pdf'),
        ])->assertRedirect();

        $admin = $this->createUser(User::ADMIN, 'admin');
        $dokumenPenguji = DokumenKpi::query()
            ->where('mahasiswa_id', $pengajuan->mahasiswa_id)
            ->where('jenis_dokumen', 'penilaian_penguji')
            ->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.verifikasi.update', $dokumenPenguji), [
                'keputusan' => DokumenKpi::REVISI,
                'catatan' => 'Unggah ulang dokumen yang ditandatangani.',
            ])
            ->assertRedirect();

        $this->actingAs($student)->post(route('mahasiswa.penilaian.dosen-penguji.unggah'), [
            'dokumen_penguji' => UploadedFile::fake()->create('penilaian-penguji-revisi.pdf', 1, 'application/pdf'),
        ])->assertRedirect();

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.index'))
            ->assertOk()
            ->assertSee('name="nilai_penguji"', false);

        $this->actingAs($student)->post(route('mahasiswa.penilaian.dosen-penguji.simpan'), [
            'nama_penguji' => 'Dosen Penguji',
            'nilai_penguji' => 92,
        ])->assertRedirect();

        $this->assertDatabaseHas('penilaian', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PENGUJI,
            'nilai' => 92,
            'status' => Penilaian::DIINPUT,
        ]);
    }

    public function test_supervisor_can_grade_only_after_admin_approves_the_latest_report(): void
    {
        [$student, $supervisor, $pengajuan] = $this->createAssignedStudent();
        $laporan = $pengajuan->laporanTerakhir;
        $laporan->update(['status_admin' => LaporanKpi::ADMIN_MENUNGGU]);

        $this->actingAs($supervisor)
            ->get(route('pembimbing.penilaian.edit', $pengajuan))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('mahasiswa.penilaian.dosen-penguji.template'))
            ->assertForbidden();

        $admin = $this->createUser(User::ADMIN, 'admin');
        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSeeText('Nadia Pratama')
            ->assertSeeText('Setujui laporan');

        $this->actingAs($student)
            ->patch(route('admin.laporan.update', $laporan), ['keputusan' => 'setujui'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.laporan.update', $laporan), ['keputusan' => 'setujui'])
            ->assertRedirect();

        $this->assertDatabaseHas('laporan_kpi', [
            'id' => $laporan->id,
            'status_admin' => LaporanKpi::ADMIN_DISETUJUI,
        ]);

        $this->actingAs($supervisor)->put(route('pembimbing.penilaian.update', $pengajuan), [
            'aksi' => 'tetapkan',
            'nilai_pelaksanaan_kpi' => 85,
            'nilai_laporan' => 80,
            'nilai_presentasi' => 60,
        ])->assertRedirect(route('pembimbing.penilaian.index'));

        $this->assertDatabaseHas('penilaian', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'jenis_penilaian' => Penilaian::PEMBIMBING,
            'status' => Penilaian::FINAL,
        ]);
    }

    public function test_admin_revision_allows_student_to_upload_a_new_report_version(): void
    {
        Storage::fake('local');
        [$student, , $pengajuan] = $this->createAssignedStudent();
        $pengajuan->laporanTerakhir->update([
            'status_admin' => LaporanKpi::ADMIN_REVISI,
            'komentar_admin' => 'Lengkapi halaman pengesahan.',
        ]);

        $this->actingAs($student)
            ->get(route('mahasiswa.laporan.index'))
            ->assertOk()
            ->assertSeeText('Lengkapi halaman pengesahan.')
            ->assertSeeText('Unggah versi perbaikan');

        $this->actingAs($student)->post(route('mahasiswa.laporan.store'), [
            'laporan' => UploadedFile::fake()->create('laporan-revisi.pdf', 10, 'application/pdf'),
        ])->assertRedirect();

        $this->assertDatabaseHas('laporan_kpi', [
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'versi' => '2',
            'status' => LaporanKpi::MENUNGGU,
            'status_admin' => LaporanKpi::ADMIN_MENUNGGU,
        ]);
    }

    public function test_non_student_cannot_export_the_supervisor_assessment(): void
    {
        [, $supervisor] = $this->createAssignedStudent();

        $this->actingAs($supervisor)
            ->get(route('mahasiswa.penilaian.dosen-pembimbing.cetak'))
            ->assertForbidden();
    }

    /**
     * @return array{User, User, PengajuanKpi}
     */
    private function createAssignedStudent(): array
    {
        $student = $this->createUser(User::MAHASISWA, 'nadia');
        $mahasiswa = Mahasiswa::query()->create([
            'user_id' => $student->id,
            'nim' => '2026001',
            'nama_lengkap' => 'Nadia Pratama',
            'email' => $student->email,
            'program_studi' => 'Informatika',
            'fakultas' => 'Fakultas Teknik',
        ]);
        $supervisor = $this->createUser(User::PEMBIMBING, 'supervisor');
        $dosen = DosenPembimbing::query()->create([
            'user_id' => $supervisor->id,
            'nidn' => '1234567890',
            'nama_lengkap' => 'Dosen Pembimbing',
            'email' => $supervisor->email,
            'program_studi' => 'Informatika',
        ]);
        $tempat = TempatKpi::query()->create([
            'nama_instansi' => 'PT Contoh',
            'jenis_instansi' => 'Perusahaan',
            'alamat' => 'Jalan Pendidikan',
            'kota' => 'Majene',
            'provinsi' => 'Sulawesi Barat',
            'status' => 'aktif',
        ]);
        $periode = PeriodeKpi::query()->create([
            'kode_periode' => 'KPI-2026',
            'nama_periode' => 'KPI 2026',
            'tahun' => 2026,
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-03-31',
            'status' => 'aktif',
        ]);
        $kelompok = KelompokKpi::query()->create([
            'periode_id' => $periode->id,
            'kode_kelompok' => 'K-2026',
            'nama_kelompok' => 'Kelompok 2026',
            'status' => 'aktif',
        ]);
        $pengajuan = PengajuanKpi::query()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'periode_id' => $periode->id,
            'tempat_kpi_id' => $tempat->id,
            'tanggal_pengajuan' => '2026-01-01',
            'keperluan' => 'Kerja Praktik',
            'status' => PengajuanKpi::BERJALAN,
        ]);
        AnggotaKelompok::query()->create([
            'kelompok_id' => $kelompok->id,
            'mahasiswa_id' => $mahasiswa->id,
            'tanggal_masuk' => '2026-01-01',
            'status' => 'aktif',
        ]);
        PenempatanDosen::query()->create([
            'dosen_id' => $dosen->id,
            'tempat_kpi_id' => $tempat->id,
            'kelompok_id' => $kelompok->id,
            'tanggal_pengajuan' => '2026-01-01',
            'status' => PenempatanDosen::DISETUJUI,
        ]);
        LaporanKpi::query()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'nama_file' => 'laporan.pdf',
            'path_file' => 'laporan/2026001/laporan.pdf',
            'versi' => '1',
            'status' => LaporanKpi::DISETUJUI,
            'status_admin' => LaporanKpi::ADMIN_DISETUJUI,
            'tanggal_upload' => now(),
            'diperiksa_at' => now(),
        ]);

        return [$student, $supervisor, $pengajuan];
    }

    private function createUser(string $role, string $username): User
    {
        return User::query()->create([
            'username' => $username,
            'email' => "{$username}@example.test",
            'password' => 'password',
            'role' => $role,
            'status' => User::AKTIF,
        ]);
    }
}
