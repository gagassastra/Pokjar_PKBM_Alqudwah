<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_crud_reset_and_toggle(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post('/pengguna', [
            'name' => 'Petugas Baru', 'username' => 'petugas1', 'email' => 'p1@example.com', 'role' => 'petugas',
            'is_active' => 1, 'password' => 'Passw0rd123', 'password_confirmation' => 'Passw0rd123',
        ])->assertRedirect('/pengguna');
        $u = User::where('username', 'petugas1')->first();
        $this->assertNotSame('Passw0rd123', $u->password);
        $this->assertTrue($u->is_active);

        $this->put("/pengguna/{$u->id}", ['name' => 'Nama Ubah', 'username' => 'petugas1', 'email' => 'p1@example.com', 'role' => 'admin', 'is_active' => 1]);
        $this->assertSame('admin', $u->fresh()->role);

        $this->put("/pengguna/{$u->id}/reset-password", ['password' => 'Baru12345', 'password_confirmation' => 'Baru12345'])->assertSessionHas('success');
        $this->assertTrue(\Hash::check('Baru12345', $u->fresh()->password));

        $this->patch("/pengguna/{$u->id}/aktif");
        $this->assertFalse($u->fresh()->is_active);
        $this->post('/logout');
        $this->post('/login', ['login' => 'petugas1', 'password' => 'Baru12345'])->assertSessionHasErrors('login');

        $this->actingAs($admin)->delete("/pengguna/{$u->id}");
        $this->assertNull(User::find($u->id));
    }

    public function test_cannot_remove_self_or_last_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $this->patch("/pengguna/{$admin->id}/aktif")->assertSessionHas('error');
        $this->delete("/pengguna/{$admin->id}")->assertSessionHas('error');
        $this->put("/pengguna/{$admin->id}", ['name' => 'A', 'username' => $admin->username, 'email' => $admin->email, 'role' => 'petugas', 'is_active' => 1])->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $user->update(['is_active' => false]);
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_can_change_own_password(): void
    {
        $user = User::factory()->create(['password' => 'Lama12345']);
        $this->actingAs($user)->put('/akun/password', ['current_password' => 'Salah', 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345'])
            ->assertSessionHasErrors('current_password');
        $this->put('/akun/password', ['current_password' => 'Lama12345', 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345'])->assertSessionHas('success');
        $this->assertTrue(\Hash::check('Baru12345', $user->fresh()->password));
    }
}