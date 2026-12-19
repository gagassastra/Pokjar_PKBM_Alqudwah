<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarkRevenueReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_mark_and_unmark_persist_in_database(): void
    {
        $user = User::factory()->create();
        $s = Student::factory()->create(['nama' => 'Tandai Aku']);

        $this->actingAs($user)->post("/siswa/{$s->id}/tandai");
        $this->assertDatabaseHas('student_marks', ['student_id' => $s->id, 'marked_by' => $user->id]);

        // refresh + login kembali
        $this->post('/logout');
        $this->post('/login', ['login' => $user->username, 'password' => 'password123']);
        $this->get('/siswa?marked=1')->assertSee('Tandai Aku');

        $this->post("/siswa/{$s->id}/tandai");
        $this->assertDatabaseMissing('student_marks', ['student_id' => $s->id]);
        $this->get('/siswa?marked=1')->assertSee('Total 0 data');

        // Soft-delete siswa yang ditandai tidak ikut dihitung di statistik dashboard
        $s2 = Student::factory()->create(['nama' => 'Terhapus Tapi Ditandai']);
        $this->post("/siswa/{$s2->id}/tandai");
        $s2->delete();
        $this->assertSame(0, app(StatsService::class)->dashboard()['marked_count']);
    }

    public function test_revenue_only_counts_active_students(): void
    {
        Student::factory()->count(2)->kelas(7)->create();               // B aktif x2
        Student::factory()->count(3)->kelas(11)->create();              // C aktif x3
        Student::factory()->kelas(8)->status('nonaktif')->create();     // tidak dihitung
        Student::factory()->kelas(12)->status('lulus')->create();       // tidak dihitung

        $rev = app(StatsService::class)->revenue();
        $this->assertSame(2 * 50000, $rev['pendapatan_b']);
        $this->assertSame(3 * 75000, $rev['pendapatan_c']);
        $this->assertSame(100000 + 225000, $rev['total']);

        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk()->assertSee('Rp325.000');

        // dashboard otomatis berubah
        Student::factory()->kelas(9)->create();
        $this->get('/dashboard')->assertSee('Rp375.000');
    }

    public function test_dashboard_counts(): void
    {
        Student::factory()->count(2)->kelas(7)->create();
        Student::factory()->kelas(10)->status('lulus')->create();
        $d = app(StatsService::class)->dashboard();
        $this->assertSame(3, $d['total']);
        $this->assertSame(2, $d['paket_b']);
        $this->assertSame(1, $d['paket_c']);
        $this->assertSame(2, $d['aktif']);
        $this->assertSame(1, $d['lulus']);
        $this->assertSame(3, $d['doc_incomplete']);
    }

    public function test_reports_html_print_pdf_excel(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Student::factory()->kelas(7)->create(['nama' => 'Laporan Satu']);
        Student::factory()->kelas(11)->create(['nama' => 'Laporan Dua']);
        Student::factory()->kelas(12)->status('lulus')->create(['nama' => 'Laporan Lulus']);

        foreach (array_keys(\App\Services\ReportService::TYPES) as $type) {
            $this->get('/laporan?type='.$type)->assertOk();
            $this->get('/laporan/cetak?type='.$type)->assertOk()->assertSee('logo_PKBM-removebg-preview.png');
            $this->get('/laporan/pdf?type='.$type)->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->get('/laporan/excel?type='.$type)->assertOk()->assertDownload();
        }

        $this->get('/laporan?type=paket-b')->assertSee('Laporan Satu')->assertDontSee('Laporan Dua');
        $this->get('/laporan?type=lulus')->assertSee('Laporan Lulus')->assertDontSee('Laporan Satu');
        $this->get('/laporan?type=semua&kelas=11')->assertSee('Laporan Dua')->assertDontSee('Laporan Satu');
        $this->get('/laporan?type=semua&q=Satu')->assertSee('Laporan Satu')->assertDontSee('Laporan Dua');
        $this->get('/laporan?type=pendapatan')->assertSee('Rp125.000');
    }
}