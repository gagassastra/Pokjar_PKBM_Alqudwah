<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_public_student_form_without_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Formulir Pendataan Siswa')
            ->assertSee('POKJAR AL-QUDWAH')
            ->assertSee('Masuk Pengelola')
            ->assertSee('logo_PKBM-removebg-preview.png')
            ->assertSee('Unggah Berkas Dokumen (Opsional)');
    }

    public function test_logged_in_user_sees_dashboard_shortcut_on_landing_page(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/')
            ->assertOk()
            ->assertSee('Buka Dashboard');
    }

    public function test_student_can_submit_self_registration_without_documents(): void
    {
        $res = $this->post('/pendaftaran', [
            'nama' => 'Ahmad Fauzi',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Bogor',
            'tanggal_lahir' => '2008-03-15',
            'nama_ayah' => 'Hasan',
            'nama_ibu' => 'Siti',
            'kelas' => 8,
            'tahun_ajaran' => '2025/2026',
            'telepon' => '081234567890',
            // mencoba memalsukan paket/status harus diabaikan backend
            'paket' => 'C',
            'status' => 'lulus',
        ]);

        $res->assertRedirect('/')->assertSessionHas('success')->assertSessionHas('registered');

        $student = Student::where('nama', 'Ahmad Fauzi')->firstOrFail();
        $this->assertSame('B', $student->paket);
        $this->assertSame(8, $student->kelas);
        $this->assertSame('aktif', $student->status);
        $this->assertNull($student->tahun_lulus);
        $this->assertSame(0, $student->documents()->count());

        $this->get('/')->assertSee('Data Siswa Berhasil Dikirim')->assertSee('Ahmad Fauzi');
    }

    public function test_student_can_submit_self_registration_with_partial_optional_documents(): void
    {
        Storage::fake('local');

        $res = $this->post('/pendaftaran', [
            'nama' => 'Rina Kartika',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2006-07-21',
            'nama_ayah' => 'Budi',
            'nama_ibu' => 'Ratna',
            'kelas' => 11,
            'tahun_ajaran' => '2025/2026',
            'documents' => [
                'ijazah' => UploadedFile::fake()->create('ijazah.pdf', 100, 'application/pdf'),
                'ktp' => UploadedFile::fake()->image('ktp.jpg', 200, 200),
                'kip' => UploadedFile::fake()->create('kip.pdf', 50, 'application/pdf'),
            ],
        ]);

        $res->assertRedirect('/')->assertSessionHasNoErrors();

        $student = Student::where('nama', 'Rina Kartika')->firstOrFail();
        $this->assertSame('C', $student->paket);
        $this->assertSame(3, $student->documents()->count());
        foreach ($student->documents as $doc) {
            Storage::disk('local')->assertExists($doc->path);
            $this->assertNull($doc->uploaded_by);
        }
    }

    public function test_public_registration_validates_inputs_and_rejects_dangerous_files(): void
    {
        $this->from('/')->post('/pendaftaran', [])
            ->assertRedirect('/')
            ->assertSessionHasErrors(['nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'nama_ayah', 'nama_ibu', 'kelas', 'tahun_ajaran']);

        $php = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->from('/')->post('/pendaftaran', [
            'nama' => 'Uji File',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Depok',
            'tanggal_lahir' => '2009-01-10',
            'nama_ayah' => 'Dedi',
            'nama_ibu' => 'Maya',
            'kelas' => 7,
            'tahun_ajaran' => '2025/2026',
            'documents' => ['akta' => $php],
        ])->assertRedirect('/')->assertSessionHasErrors('documents.akta');
    }
}
