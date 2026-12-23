<?php

namespace App\Http\Controllers;

use App\Http\Requests\Akun\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

class AkunPasswordController extends Controller
{
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        $request->session()->regenerate();

        return back()
            ->with('success', 'Kata sandi berhasil diperbarui.')
            ->with('active_tab', 'keamanan');
    }
}
