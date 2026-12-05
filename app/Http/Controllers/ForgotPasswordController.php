<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function showUsername(): View
    {
        return view('auth.forgot');
    }

    /**
     * Langkah 1: cocokkan nama pengguna lalu simpan id-nya di sesi.
     * Pertanyaan rahasia baru ditampilkan setelah nama pengguna dikenali.
     */
    public function checkUsername(Request $request): RedirectResponse
    {
        $data = $request->validate(['username' => ['required', 'string', 'max:40']]);

        $user = User::where('username', mb_strtolower(trim($data['username'])))->first();

        if (! $user) {
            throw ValidationException::withMessages(['username' => 'Nama pengguna tidak ditemukan.']);
        }

        if (blank($user->security_question) || blank($user->security_answer)) {
            throw ValidationException::withMessages([
                'username' => 'Akun ini belum mengatur pertanyaan rahasia, jadi pemulihan mandiri belum bisa dipakai. '
                    .'Masuk ke akun ini lalu buka Pengaturan, atau minta anggota keluarga lain mengatur ulang kata sandi lewat Pengaturan → Kelola pengguna.',
            ]);
        }

        $request->session()->put('reset_user_id', $user->id);

        return redirect()->route('password.reset');
    }

    public function showReset(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('password.request')
                ->withErrors(['username' => 'Masukkan nama pengguna terlebih dahulu.']);
        }

        return view('auth.reset', [
            'username' => $user->username,
            'question' => $user->security_question,
        ]);
    }

    /**
     * Langkah 2: verifikasi jawaban rahasia (tanpa membedakan huruf besar/kecil)
     * lalu ganti kata sandi.
     */
    public function reset(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('password.request')
                ->withErrors(['username' => 'Masukkan nama pengguna terlebih dahulu.']);
        }

        $data = $request->validate([
            'answer' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        if (! Hash::check(mb_strtolower(trim($data['answer'])), (string) $user->security_answer)) {
            throw ValidationException::withMessages([
                'answer' => 'Jawaban pertanyaan rahasia tidak cocok.',
            ]);
        }

        $user->update(['password' => $data['password']]);
        $request->session()->forget('reset_user_id');

        return redirect()->route('login')->with('ok', 'Kata sandi berhasil diperbarui. Silakan masuk.');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('reset_user_id');

        return $id ? User::find($id) : null;
    }
}
