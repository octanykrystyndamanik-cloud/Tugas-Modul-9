<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'role' => 'required|in:resepsionis,dokter,perawat,apoteker',
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $data['email'])
            ->where('role', $data['role'])
            ->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return back()
                ->withInput($request->only('email', 'role'))
                ->with('error', 'Email, peran, atau kata sandi tidak sesuai.');
        }

        $request->session()->regenerate();
        $request->session()->put('user_id', $user->id);
        $request->session()->put('user_name', $user->name);
        $request->session()->put('user_role', $user->role);

        return redirect()->route('dashboard');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $req)
    {
        $data = $req->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:resepsionis,dokter,perawat,apoteker',
            'no_hp' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'agreement' => 'accepted',
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.unique' => 'Email sudah terdaftar di sistem.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'agreement.accepted' => 'Anda harus menyetujui kebijakan privasi.',
        ]);

        DB::table('users')->insert([
            'name' => $data['nama'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'nohp' => $data['no_hp'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('login')->with('msg', 'Berhasil mendaftar! Silakan masuk dengan akun baru Anda.');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showforgotpassword(Request $request)
    {
        return view('auth.forget-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $user = DB::table('users')->where('email', $request->email)->first();

        if (!$user) {
            return back()->with('error', 'Email tidak ditemukan.');
        }

        $status = Password::sendResetLink(['email' => $request->email]);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'Tautan reset password telah dikirim ke email Anda.');
        }

        return back()->with('error', 'Gagal mengirim tautan reset password.');
    }
}