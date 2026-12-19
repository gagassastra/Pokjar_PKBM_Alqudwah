<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function pdf(string $name = 'kk.pdf', int $kb = 50): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'application/pdf');
    }

    public function test_upload_view_download_replace_delete(): void
    {
        $this->actingAs($admin = User::factory()->admin()->create());
        $s = Student::factory()->create(['nama' => 'Dina']);

        $this->post("/siswa/{$s->id}/dokumen", ['type' => 'kk', 'file' => $this->pdf()])->assertSessionHas('success');
        $doc = $s->documents()->first();
        $this->assertNotNull($doc);
        Storage::disk('local')->assertExists($doc->path);
        $this->assertStringStartsWith("students/{$s->id}/kk_", $doc->path);

        $this->get("/dokumen/{$doc->id}/lihat")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get("/dokumen/{$doc->id}/unduh")->assertOk()->assertDownload();

        // ganti: file lama terhapus, dokumen lain tidak terpengaruh
        $this->post("/siswa/{$s->id}/dokumen", ['type' => 'ktp', 'file' => $this->pdf('ktp.pdf')]);
        $ktp = $s->documents()->where('type', 'ktp')->first();
        $old = $doc->path;
        $this->post("/siswa/{$s->id}/dokumen", ['type' => 'kk', 'file' => $this->pdf('kk2.pdf')]);
        $doc->refresh();
        $this->assertNotSame($old, $doc->path);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($doc->path);
        Storage::disk('local')->assertExists($ktp->path);
        $this->assertSame(2, $s->documents()->count());

        $this->delete("/dokumen/{$doc->id}")->assertSessionHas('success');
        Storage::disk('local')->assertMissing($doc->path);
        Storage::disk('local')->assertExists($ktp->path);
        $this->assertSame(1, $s->documents()->count());
    }

    public function test_rejects_dangerous_or_oversized_files(): void
    {
        $this->actingAs(User::factory()->create());
        $s = Student::factory()->create();

        $php = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->post("/siswa/{$s->id}/dokumen", ['type' => 'kk', 'file' => $php])->assertSessionHasErrors('file');

        $tmp = tempnam(sys_get_temp_dir(), 'evil');
        file_put_contents($tmp, '<?php system($_GET[1]); ?>');
        $fake = new UploadedFile($tmp, 'evil.pdf', 'application/pdf', null, true); // nama & mime klien palsu
        $this->post("/siswa/{$s->id}/dokumen", ['type' => 'kk', 'file' => $fake])->assertSessionHasErrors('file');

        $big = UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf');
        $this->post("/siswa/{$s->id}/dokumen", ['type' => 'kk', 'file' => $big])->assertSessionHasErrors('file');

        $this->post("/siswa/{$s->id}/dokumen", ['type' => 'bogus', 'file' => $this->pdf()])->assertSessionHasErrors('type');
        $this->assertSame(0, $s->documents()->count());

        // Error upload tampil saat membuka detail siswa dan otomatis memilih tab dokumen
        $this->followingRedirects()
            ->post("/siswa/{$s->id}/dokumen", ['type' => 'kk', 'file' => $php])
            ->assertOk()
            ->assertSee('Dokumen gagal diunggah:');
    }

    public function test_petugas_cannot_delete_documents_and_guests_cannot_view(): void
    {
        $s = Student::factory()->create();
        $this->actingAs(User::factory()->create())->post("/siswa/{$s->id}/dokumen", ['type' => 'kk', 'file' => $this->pdf()]);
        $doc = $s->documents()->first();

        $this->delete("/dokumen/{$doc->id}")->assertForbidden();
        $this->post('/logout');
        $this->get("/dokumen/{$doc->id}/lihat")->assertRedirect('/login');
        $this->get("/dokumen/{$doc->id}/unduh")->assertRedirect('/login');
    }

    public function test_completeness_indicator(): void
    {
        $this->actingAs(User::factory()->create());
        $s = Student::factory()->create();
        $this->assertSame('belum_tersedia', $s->fresh()->doc_status);
        $this->assertSame(0, $s->fresh()->doc_percent);

        foreach (['kk', 'ijazah'] as $t) {
            $this->post("/siswa/{$s->id}/dokumen", ['type' => $t, 'file' => $this->pdf("$t.pdf")]);
        }
        $s = $s->fresh();
        $this->assertSame('belum_lengkap', $s->doc_status);
        $this->assertSame(50, $s->doc_percent);

        foreach (['ktp', 'akta'] as $t) {
            $this->post("/siswa/{$s->id}/dokumen", ['type' => $t, 'file' => $this->pdf("$t.pdf")]);
        }
        $s = $s->fresh();
        $this->assertSame('lengkap', $s->doc_status);
        $this->assertSame(100, $s->doc_percent);

        // filter daftar (kurang mencakup 0 dokumen & sebagian dokumen)
        $this->get('/siswa?doc=lengkap')->assertSee($s->nama);
        $this->get('/siswa?doc=belum_lengkap')->assertDontSee($s->nama);
        $this->get('/siswa?doc=kurang')->assertDontSee($s->nama);

        $kosong = Student::factory()->create(['nama' => 'Kosong Dokumen']);
        $this->get('/siswa?doc=kurang')->assertSee($kosong->nama)->assertDontSee($s->nama);
    }
}