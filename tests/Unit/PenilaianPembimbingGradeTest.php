<?php

namespace Tests\Unit;

use App\Models\Penilaian;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PenilaianPembimbingGradeTest extends TestCase
{
    #[DataProvider('gradeBoundaries')]
    public function test_template_grade_matches_its_thresholds(float $nilai, string $expected): void
    {
        $this->assertSame($expected, Penilaian::predikatPembimbing($nilai));
    }

    public static function gradeBoundaries(): array
    {
        return [
            'A starts at 85' => [85, 'A'],
            'A minus below 85' => [84.99, 'A-'],
            'A minus strictly above 80' => [80.01, 'A-'],
            '80 belongs to B plus' => [80, 'B+'],
            'B plus starts at 75' => [75, 'B+'],
            'B starts at 70' => [70, 'B'],
            'B minus starts at 65' => [65, 'B-'],
            'C starts at 50' => [50, 'C'],
            'D starts at 40' => [40, 'D'],
            'E below 40' => [39.99, 'E'],
        ];
    }
}
