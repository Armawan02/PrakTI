<?php

namespace Tests\Feature\Admin;

use App\Models\LaporanKpi;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_newest_report_waiting_for_verification_first(): void
    {
        $admin = User::query()->create([
            'username' => 'admin',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => User::ADMIN,
            'status' => User::AKTIF,
        ]);
        $olderReport = $this->createWaitingReport('student-older', '2026001', 'Alya Pratama');
        $newerReport = $this->createWaitingReport('student-newer', '2026002', 'Bima Saputra');

        $response = $this->actingAs($admin)->get(route('admin.laporan.index'));

        $response->assertOk()
            ->assertViewHas('laporan', fn ($laporan) => $laporan->getCollection()->pluck('id')->all() === [
                $newerReport->id,
                $olderReport->id,
            ]);
    }

    private function createWaitingReport(string $username, string $nim, string $name): LaporanKpi
    {
        $user = User::query()->create([
            'username' => $username,
            'email' => "{$username}@example.test",
            'password' => 'password',
            'role' => User::MAHASISWA,
            'status' => User::AKTIF,
        ]);
        $mahasiswa = Mahasiswa::query()->create([
            'user_id' => $user->id,
            'nim' => $nim,
            'nama_lengkap' => $name,
            'email' => $user->email,
            'program_studi' => 'Informatika',
            'fakultas' => 'Fakultas Teknik',
        ]);

        return LaporanKpi::query()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'nama_file' => 'laporan.pdf',
            'path_file' => "laporan/{$nim}/laporan.pdf",
            'versi' => '1',
            'status' => LaporanKpi::DISETUJUI,
            'status_admin' => LaporanKpi::ADMIN_MENUNGGU,
            'tanggal_upload' => now(),
        ]);
    }
}
