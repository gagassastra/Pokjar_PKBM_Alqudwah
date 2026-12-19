<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_are_protected_before_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Formulir Pendataan Siswa');

        foreach (['/dashboard', '/siswa', '/siswa/create', '/laporan', '/kenaikan-kelas', '/pengguna'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_login_page_uses_official_logo(): void
    {
        $this->get('/login')->assertOk()->assertSee('logo_PKBM-removebg-preview.png');
        $this->assertFileExists(public_path('images/logo_PKBM-removebg-preview.png'));
    }

    public function test_login_success_with_username_and_email_then_logout(): void
    {
        $user = User::factory()->create(['username' => 'budi', 'email' => 'budi@example.com', 'password' => 'Rahasia123']);

        $this->post('/login', ['login' => 'budi', 'password' => 'Rahasia123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard');

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', ['login' => 'budi@example.com', 'password' => 'Rahasia123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_failure(): void
    {
        User::factory()->create(['username' => 'budi', 'password' => 'Rahasia123']);

        $this->from('/login')->post('/login', ['login' => 'budi', 'password' => 'salah'])
            ->assertRedirect('/login')->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_password_is_hashed(): void
    {
        $user = User::factory()->create(['password' => 'Rahasia123']);
        $this->assertNotSame('Rahasia123', $user->password);
        $this->assertTrue(\Hash::check('Rahasia123', $user->password));
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create(['username' => 'off', 'password' => 'Rahasia123']);
        $this->post('/login', ['login' => 'off', 'password' => 'Rahasia123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_petugas_cannot_access_admin_pages(): void
    {
        $petugas = User::factory()->create();
        $student = Student::factory()->create();

        $this->actingAs($petugas);
        $this->get('/pengguna')->assertForbidden();
        $this->get('/kenaikan-kelas')->assertForbidden();
        $this->post('/kenaikan-kelas', [])->assertForbidden();
        $this->delete("/siswa/{$student->id}")->assertForbidden();
        $this->get('/laporan?type=pendapatan')->assertForbidden();
        $this->assertNotNull(Student::find($student->id));

        $this->get('/siswa')->assertOk();
        $this->get('/dashboard')->assertOk()->assertDontSee('Total Pendapatan');
    }

    public function test_admin_can_access_everything(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        foreach (['/', '/dashboard', '/siswa', '/siswa/create', '/laporan', '/kenaikan-kelas', '/pengguna', '/pengguna/create', '/akun'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}