<?php

namespace App\Http\Controllers\Sia\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

/** Akun milik pengguna yang sedang login (berbeda dari menu Administrator yang khusus Super Admin). */
class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return Inertia::render('Sia/Admin/Account/Index', [
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'last_login_at' => $user->last_login_at
                    ? \Illuminate\Support\Carbon::parse($user->last_login_at)->setTimezone(config('sia.timezone'))->format('d/m/Y H.i')
                    : null,
            ],
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->forceFill($data)->save();
        AuditLog::record('update', 'akun', 'Memperbarui profil akun sendiri.');

        return back()->with('success', 'Profil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(10)->letters()->mixedCase()->numbers()],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        ]);

        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();
        AuditLog::record('update', 'akun', 'Mengubah kata sandi akun sendiri.');

        return back()->with('success', 'Kata sandi berhasil diubah.');
    }
}
