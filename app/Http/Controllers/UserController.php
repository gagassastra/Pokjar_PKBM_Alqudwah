<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $like = $term !== '' ? '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%' : null;

        $users = User::query()
            ->when($like, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', $v)->orWhere('username', 'like', $v)->orWhere('email', 'like', $v)))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => 'petugas', 'is_active' => true])]);
    }

    public function store(UserRequest $request)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        User::create($data);

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(UserRequest $request, User $user)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($user->id === $request->user()->id && (! $data['is_active'] || $data['role'] !== 'admin')) {
            return back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan atau menurunkan hak akses akun Anda sendiri.');
        }
        if ($this->wouldRemoveLastAdmin($user, $data['role'], $data['is_active'])) {
            return back()->withInput()->with('error', 'Minimal harus ada satu administrator aktif.');
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $user->update(['password' => $data['password']]);

        return back()->with('success', 'Password pengguna "'.$user->name.'" berhasil direset.');
    }

    public function toggleActive(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }
        if ($user->is_active && $this->wouldRemoveLastAdmin($user, $user->role, false)) {
            return back()->with('error', 'Minimal harus ada satu administrator aktif.');
        }
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Akun "'.$user->name.'" berhasil '.($user->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        if ($this->wouldRemoveLastAdmin($user, 'petugas', false)) {
            return back()->with('error', 'Minimal harus ada satu administrator aktif.');
        }
        $user->delete();

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    private function wouldRemoveLastAdmin(User $user, string $newRole, bool $newActive): bool
    {
        if (! ($user->role === 'admin' && $user->is_active)) {
            return false;
        }
        if ($newRole === 'admin' && $newActive) {
            return false;
        }

        return User::where('role', 'admin')->where('is_active', true)->where('id', '!=', $user->id)->doesntExist();
    }
}