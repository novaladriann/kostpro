<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer(['layouts.dashboard', 'dashboard'], function ($view) {
            $request = request();
            $cached = $request->attributes->get('_kostpro_shell_meta');

            if (!is_array($cached)) {
                try {
                    $row = DB::table('kos')
                        ->select([
                            'id_kost',
                            'nama_kost',
                            'alamat',
                            'deskripsi',
                            'fasilitas',
                            DB::raw('(SELECT COUNT(*) FROM kamar) as jumlah_kamar_aktif'),
                        ])
                        ->orderBy('id_kost')
                        ->first();

                    if ($row) {
                        $cached = [
                            'profilKost' => (object) [
                                'id_kost' => $row->id_kost,
                                'nama_kost' => $row->nama_kost ?: 'KOSTPRO',
                                'alamat' => $row->alamat,
                                'deskripsi' => $row->deskripsi,
                                'fasilitas' => $row->fasilitas,
                            ],
                            'jumlahKamarAktif' => (int) $row->jumlah_kamar_aktif,
                        ];
                    } else {
                        $cached = [
                            'profilKost' => (object) [
                                'id_kost' => null,
                                'nama_kost' => 'KOSTPRO',
                                'alamat' => null,
                                'deskripsi' => null,
                                'fasilitas' => null,
                            ],
                            'jumlahKamarAktif' => (int) DB::table('kamar')->count(),
                        ];
                    }
                } catch (\Throwable) {
                    $cached = [
                        'profilKost' => (object) [
                            'id_kost' => null,
                            'nama_kost' => 'KOSTPRO',
                            'alamat' => null,
                            'deskripsi' => null,
                            'fasilitas' => null,
                        ],
                        'jumlahKamarAktif' => 0,
                    ];
                }

                $request->attributes->set('_kostpro_shell_meta', $cached);
            }

            $view->with($cached);
        });
    }
}
