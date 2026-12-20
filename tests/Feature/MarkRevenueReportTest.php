<?php

namespace Tests\Feature;

use App\Exports\ReportExport;
use App\Models\Student;
use App\Models\User;
use App\Services\ReportService;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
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

    public function test_revenue_only_counts_active_students_under_25(): void
    {
        Student::factory()->count(2)->kelas(7)->age(16)->create();      // B aktif <25 x2 (dihitung)
        Student::factory()->count(3)->kelas(11)->age(20)->create();     // C aktif <25 x3 (dihitung)
        Student::factory()->kelas(8)->age(15)->status('nonaktif')->create(); // nonaktif (tidak dihitung)
        Student::factory()->kelas(12)->age(18)->status('lulus')->create();   // lulus (tidak dihitung)
        Student::factory()->kelas(7)->age(25)->create();                // tepat 25 tahun (tidak dihitung)
        Student::factory()->kelas(11)->age(30)->create();               // di atas 25 tahun (tidak dihitung)
        Student::factory()->kelas(9)->create(['tanggal_lahir' => null]); // tanggal lahir kosong (tidak dihitung)

        $stats = app(StatsService::class);
        $rev = $stats->revenue();
        $this->assertSame(2, $rev['aktif_b']);
        $this->assertSame(3, $rev['aktif_c']);
        $this->assertSame(2 * 50000, $rev['pendapatan_b']);
        $this->assertSame(3 * 75000, $rev['pendapatan_c']);
        $this->assertSame(100000 + 225000, $rev['total']);

        // Siswa aktif tetap menghitung seluruh siswa aktif (termasuk >= 25 th / tgl lahir kosong),
        // sedangkan kolom pendapatan per kelas hanya menghitung siswa aktif < 25 th.
        $dash = $stats->dashboard();
        $this->assertSame(8, $dash['aktif']);
        $kelasRows = collect($dash['kelas_rows'])->keyBy('kelas');
        $this->assertSame(3, $kelasRows[7]['aktif']);
        $this->assertSame(2 * 50000, $kelasRows[7]['pendapatan']);
        $this->assertSame(1, $kelasRows[9]['aktif']);
        $this->assertSame(0, $kelasRows[9]['pendapatan']);
        $this->assertSame(4, $kelasRows[11]['aktif']);
        $this->assertSame(3 * 75000, $kelasRows[11]['pendapatan']);

        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk()->assertSee('Rp325.000');

        // dashboard otomatis berubah saat siswa aktif <25 tahun ditambahkan
        Student::factory()->kelas(9)->age(24)->create();
        $this->get('/dashboard')->assertSee('Rp375.000');
    }

    public function test_revenue_age_boundary_and_student_detail_display(): void
    {
        $cutoff = now()->startOfDay()->subYearsNoOverflow(25);

        $justUnder25 = Student::factory()->kelas(7)->create([
            'nama' => 'Hampir 25',
            'tanggal_lahir' => $cutoff->copy()->addDay()->toDateString(),
        ]);
        $exact25 = Student::factory()->kelas(7)->create([
            'nama' => 'Genap 25',
            'tanggal_lahir' => $cutoff->toDateString(),
        ]);
        $noDob = Student::factory()->kelas(10)->create([
            'nama' => 'Tanpa Tanggal Lahir',
            'tanggal_lahir' => null,
        ]);

        $this->assertTrue($justUnder25->isRevenueEligible());
        $this->assertSame(50000, $justUnder25->fee);
        $this->assertFalse($exact25->isRevenueEligible());
        $this->assertSame(0, $exact25->fee);
        $this->assertFalse($noDob->isRevenueEligible());
        $this->assertSame(0, $noDob->fee);

        $rev = app(StatsService::class)->revenue();
        $this->assertSame(1, $rev['aktif_b']);
        $this->assertSame(0, $rev['aktif_c']);
        $this->assertSame(50000, $rev['total']);

        $this->actingAs(User::factory()->create());
        $this->get("/siswa/{$justUnder25->id}")->assertOk()->assertSee('Dihitung (aktif, usia 24 tahun)');
        $this->get("/siswa/{$exact25->id}")->assertOk()->assertSee('Tidak dihitung (usia 25 tahun, batas &lt; 25 tahun)', false);
        $this->get("/siswa/{$noDob->id}")->assertOk()->assertSee('Tidak dihitung (tanggal lahir belum diisi)');
        $this->get("/siswa/{$exact25->id}/cetak")->assertOk()->assertSee('tidak dihitung');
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
        Student::factory()->kelas(7)->age(16)->create(['nama' => 'Laporan Satu']);
        Student::factory()->kelas(11)->age(22)->create(['nama' => 'Laporan Dua']);
        Student::factory()->kelas(11)->age(28)->create(['nama' => 'Laporan Dewasa']);
        Student::factory()->kelas(8)->create(['nama' => 'Laporan Kosong Lahir', 'tanggal_lahir' => null]);
        Student::factory()->kelas(12)->status('lulus')->create(['nama' => 'Laporan Lulus']);

        foreach (array_keys(ReportService::TYPES) as $type) {
            $this->get('/laporan?type='.$type)->assertOk();
            $this->get('/laporan/cetak?type='.$type)->assertOk()->assertSee('logo_PKBM-removebg-preview.png');
            $this->get('/laporan/pdf?type='.$type)->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->get('/laporan/excel?type='.$type)->assertOk()->assertDownload();
        }

        $this->get('/laporan?type=paket-b')->assertSee('Laporan Satu')->assertDontSee('Laporan Dua');
        $this->get('/laporan?type=lulus')->assertSee('Laporan Lulus')->assertDontSee('Laporan Satu');
        $this->get('/laporan?type=semua&kelas=11')->assertSee('Laporan Dua')->assertDontSee('Laporan Satu');
        $this->get('/laporan?type=semua&q=Satu')->assertSee('Laporan Satu')->assertDontSee('Laporan Dua');

        $this->get('/laporan?type=pendapatan')
            ->assertSee('Laporan Satu')
            ->assertSee('Laporan Dewasa')
            ->assertSee('28 tahun')
            ->assertSee('Laporan Kosong Lahir')
            ->assertSee('Belum diisi')
            ->assertSee('Tidak dihitung (usia &gt;= 25 th / tgl lahir kosong)', false)
            ->assertSee('2 siswa')
            ->assertSee('Rp125.000');

        $report = app(ReportService::class)->build(['type' => 'pendapatan']);
        $export = new ReportExport($report);
        $this->assertInstanceOf(WithStrictNullComparison::class, $export);
        $dewasaRow = collect($export->array())->first(fn ($row) => ($row[2] ?? null) === 'Laporan Dewasa');
        $this->assertSame(0, $dewasaRow[8]);
    }
}