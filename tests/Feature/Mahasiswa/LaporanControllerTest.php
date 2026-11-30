<?php

namespace Tests\Feature\Mahasiswa;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LaporanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_download_the_report_template_pdf(): void
    {
        $student = $this->createUser(User::MAHASISWA);

        $response = $this->actingAs($student)->get(route('mahasiswa.laporan.template'));

        $response->assertDownload('Template_Laporan_KPI_Informatika.pdf')
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_student_can_preview_the_report_template_pdf_in_the_browser(): void
    {
        $student = $this->createUser(User::MAHASISWA);

        $this->actingAs($student)
            ->get(route('mahasiswa.laporan.template', ['lihat' => 1]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeaderContains('content-disposition', 'inline');
    }

    #[DataProvider('nonStudentRoles')]
    public function test_non_student_role_cannot_download_the_report_template(string $role): void
    {
        $user = $this->createUser($role);

        $this->actingAs($user)
            ->get(route('mahasiswa.laporan.template'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_to_download_the_report_template(): void
    {
        $this->get(route('mahasiswa.laporan.template'))
            ->assertRedirect(route('login'));
    }

    private function createUser(string $role): User
    {
        return User::query()->create([
            'username' => $role,
            'email' => "{$role}@example.test",
            'password' => 'password',
            'role' => $role,
            'status' => User::AKTIF,
        ]);
    }

    public static function nonStudentRoles(): array
    {
        return [
            'admin' => [User::ADMIN],
            'pembimbing' => [User::PEMBIMBING],
        ];
    }
}
