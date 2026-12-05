<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $users = User::withCount('transactions')->orderBy('name')->orderBy('id')->get();

        return view('settings.index', compact('users'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'username' => [
                'required', 'string', 'max:40', 'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
        ]);

        $user->update([
            'name' => trim($data['name']),
            'username' => strtolower(trim($data['username'])),
        ]);

        return back()->with('ok', 'Profil diperbarui.');
    }

    /**
     * Pertanyaan rahasia dipakai halaman "Lupa kata sandi" saat pengguna
     * tidak bisa masuk. Jawaban disimpan sebagai hash (cast "hashed").
     */
    public function updateSecurity(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'security_question' => ['required', 'string', 'max:150'],
            'security_answer' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $request->user()->update([
            'security_question' => trim($data['security_question']),
            'security_answer' => mb_strtolower(trim($data['security_answer'])),
        ]);

        return back()->with('ok', 'Pertanyaan rahasia diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('ok', 'Kata sandi diperbarui.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'max:40', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        User::create([
            'name' => trim($data['name']),
            'username' => strtolower(trim($data['username'])),
            'password' => $data['password'],
        ]);

        return back()->with('ok', 'Pengguna ditambahkan.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'username' => [
                'required', 'string', 'max:40', 'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
        ]);

        $user->update([
            'name' => trim($data['name']),
            'username' => strtolower(trim($data['username'])),
        ]);

        return back()->with('ok', 'Pengguna diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        $user->update(['password' => $data['password']]);

        return back()->with('ok', 'Kata sandi '.$user->username.' diperbarui.');
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('warn', 'Tidak bisa menghapus akun sendiri.');
        }

        if ($user->transactions()->exists()) {
            return back()->with('warn', 'Pengguna sudah punya riwayat transaksi, tidak bisa dihapus.');
        }

        $user->delete();

        return back()->with('ok', 'Pengguna dihapus.');
    }
}
