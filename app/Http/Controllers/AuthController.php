<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login terpadu (Pemilik & Penghuni).
     */
    public function showLogin()
    {
        return view('login');
    }

    /**
     * Kompatibilitas URL lama: arahkan ke portal login terpadu.
     */
    public function showLoginPenghuni()
    {
        return redirect()->route('login');
    }

    /**
     * Login terpadu: mengarahkan otomatis berdasarkan role pengguna.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Email atau kata sandi tidak sesuai.',
                ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if ($user->role === 'pemilik') {
            return redirect()->route('dashboard');
        }

        if ($user->role === 'penghuni') {
            if (!$user->penghuni) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withInput($request->only('email'))
                    ->withErrors([
                        'email' => 'Akun penghuni belum terhubung dengan data penghuni. Hubungi pemilik kost.',
                    ]);
            }

            return redirect()->route('penghuni.dashboard');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => 'Peran akun tidak dikenali.',
            ]);
    }

    /** Login khusus API: mengembalikan token Sanctum untuk pemilik, bukan redirect halaman web. */
    public function loginApi(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Parameter permintaan tidak valid.', 'error' => [
                'code' => 422, 'message' => 'Validasi gagal.', 'status' => 'INVALID_ARGUMENT',
                'details' => $validator->errors(),
            ]], 422);
        }
        $user = User::where('email', $request->input('email'))->where('role', 'pemilik')->first();
        if (!$user || !\Illuminate\Support\Facades\Hash::check($request->input('password'), $user->password)) {
            return response()->json(['message' => 'Email atau kata sandi tidak sesuai.', 'error' => [
                'code' => 401, 'message' => 'Kredensial tidak valid.', 'status' => 'UNAUTHORIZED', 'details' => (object) [],
            ]], 401);
        }
        $token = $user->createToken('postman-api')->plainTextToken;
        return response()->json(['message' => 'Login berhasil.', 'data' => [
            'access_token' => $token,
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role],
        ]], 200);
    }

    /**
     * Kompatibilitas endpoint POST /login/penghuni lama.
     */
    public function loginPenghuni(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])
            ->where('role', 'penghuni')
            ->first();

        if (!$user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Akun penghuni belum dibuatkan oleh pemilik.',
                ]);
        }

        if (!Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'role' => 'penghuni',
        ], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Email atau kata sandi tidak sesuai.',
                ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if (!$user->penghuni) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Akun penghuni belum memiliki data penghuni.',
                ]);
        }

        return redirect()->route('penghuni.dashboard');
    }

    public function me(Request $request)
    {
        $user = $request->user();
        return response()->json(['message' => '', 'data' => [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role,
        ]], 200);
    }

    public function logoutApi(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Logout berhasil.', 'data' => null], 200);
    }

    /**
     * Logout.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
