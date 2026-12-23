<?php

namespace App\Services;

use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PenghuniAccountService
{
    // Tanpa karakter yang mudah tertukar: 0/O/o, 1/I/l.
    private const PASSWORD_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';

    public function buatAkun(int $idPenghuni, array $data): array
    {
        return DB::transaction(function () use ($idPenghuni, $data) {
            $penghuni = Penghuni::query()
                ->where('id_penghuni', $idPenghuni)
                ->lockForUpdate()
                ->first();

            if (!$penghuni) {
                return $this->fail(404, 'TENANT_NOT_FOUND', 'Data penghuni tidak ditemukan.');
            }

            if ($penghuni->user_id !== null) {
                return $this->fail(
                    422,
                    'ACCOUNT_ALREADY_EXISTS',
                    'Penghuni ini sudah memiliki akun portal yang aktif.'
                );
            }

            $email = strtolower(trim((string) $data['email']));
            $temporaryPassword = !empty($data['password'])
                ? (string) $data['password']
                : $this->generateTemporaryPassword();

            $user = User::create([
                'name' => $penghuni->nama_penghuni,
                'email' => $email,
                'password' => Hash::make($temporaryPassword),
                'role' => 'penghuni',
            ]);

            $penghuni->user_id = $user->id;
            if (empty($penghuni->email)) {
                $penghuni->email = $email;
            }
            $penghuni->save();

            return $this->ok(
                'Akun portal penghuni berhasil dibuat.',
                [
                    'id_penghuni' => $penghuni->id_penghuni,
                    'nama_penghuni' => $penghuni->nama_penghuni,
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'temporary_password' => $temporaryPassword,
                ],
                201
            );
        });
    }

    public function resetPassword(int $idPenghuni, ?string $customPassword = null): array
    {
        return DB::transaction(function () use ($idPenghuni, $customPassword) {
            $penghuni = Penghuni::query()
                ->with('user')
                ->where('id_penghuni', $idPenghuni)
                ->lockForUpdate()
                ->first();

            if (!$penghuni) {
                return $this->fail(404, 'TENANT_NOT_FOUND', 'Data penghuni tidak ditemukan.');
            }

            if (!$penghuni->user) {
                return $this->fail(
                    422,
                    'ACCOUNT_NOT_FOUND',
                    'Penghuni ini belum memiliki akun portal.'
                );
            }

            $temporaryPassword = ($customPassword !== null && $customPassword !== '')
                ? $customPassword
                : $this->generateTemporaryPassword();

            $penghuni->user->password = Hash::make($temporaryPassword);
            $penghuni->user->save();

            return $this->ok(
                'Kata sandi sementara akun portal berhasil direset.',
                [
                    'id_penghuni' => $penghuni->id_penghuni,
                    'nama_penghuni' => $penghuni->nama_penghuni,
                    'user_id' => $penghuni->user->id,
                    'email' => $penghuni->user->email,
                    'temporary_password' => $temporaryPassword,
                ],
                200
            );
        });
    }

    private function generateTemporaryPassword(int $length = 10): string
    {
        $maxIndex = strlen(self::PASSWORD_ALPHABET) - 1;
        $password = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= self::PASSWORD_ALPHABET[random_int(0, $maxIndex)];
        }

        return $password;
    }

    private function ok(string $message, array $data, int $status = 200): array
    {
        return [
            'ok' => true,
            'status' => $status,
            'message' => $message,
            'data' => $data,
        ];
    }

    private function fail(int $status, string $code, string $message): array
    {
        return [
            'ok' => false,
            'status' => $status,
            'code' => $code,
            'message' => $message,
        ];
    }
}
