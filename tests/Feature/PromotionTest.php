<?php

namespace Tests\Feature;

use App\Models\ClassHistory;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionTest extends TestCase
{
    use RefreshDatabase;

    public function test_promotion_rules_for_each_class(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $map = [7 => ['B', 8], 8 => ['B', 9], 9 => ['C', 10], 10 => ['C', 11], 11 => ['C', 12]];
        $students = [];
        foreach ($map as $kelas => $_) {
            $students[$kelas] = Student::factory()->kelas($kelas)->create();
        }
        $students[12] = Student::factory()->kelas(12)->create();

        $this->get('/kenaikan-kelas?tahun_ajaran=2026/2027')->assertOk();
        $this->post('/kenaikan-kelas', ['tahun_ajaran' => '2026/2027', 'students' => collect($students)->pluck('id')->all()])
            ->assertSessionHas('success');

        foreach ($map as $kelas => [$paket, $to]) {
            $s = $students[$kelas]->fresh();
            $this->assertSame($to, $s->kelas, "kelas $kelas");
            $this->assertSame($paket, $s->paket, "paket dari kelas $kelas");
            $this->assertSame('aktif', $s->status);
            $this->assertSame('2026/2027', $s->tahun_ajaran);
        }
        $lulus = $students[12]->fresh();
        $this->assertSame('lulus', $lulus->status);
        $this->assertSame(12, $lulus->kelas);
        $this->assertSame('2025/2026', $lulus->tahun_lulus);
        $this->assertNotNull(Student::find($lulus->id)); // tidak dihapus

        $this->assertSame(6, ClassHistory::count());
        $this->assertSame('lulus', ClassHistory::where('student_id', $lulus->id)->first()->tipe);
        $this->get("/siswa/{$lulus->id}?tab=riwayat")->assertSee('LULUS');
    }

    public function test_no_double_promotion(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $s = Student::factory()->kelas(7)->create();
        $data = ['tahun_ajaran' => '2026/2027', 'students' => [$s->id]];

        $this->post('/kenaikan-kelas', $data);
        $this->post('/kenaikan-kelas', $data)->assertSessionHas('success');

        $this->assertSame(8, $s->fresh()->kelas);
        $this->assertSame(1, ClassHistory::where('student_id', $s->id)->count());
    }

    public function test_only_active_students_are_promoted(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $off = Student::factory()->kelas(7)->status('nonaktif')->create();
        $done = Student::factory()->kelas(12)->status('lulus')->create();

        $this->post('/kenaikan-kelas', ['tahun_ajaran' => '2026/2027', 'students' => [$off->id, $done->id]]);
        $this->assertSame(7, $off->fresh()->kelas);
        $this->assertSame(0, ClassHistory::count());
    }

    public function test_requires_selection(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/kenaikan-kelas', ['tahun_ajaran' => '2026/2027'])->assertSessionHasErrors('students');
    }
}