<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NotifikasiService
{
    /**
     * Mengambil ringkasan notifikasi operasional pemilik dalam tepat 2 query SQL
     * (ringan untuk TiDB Cloud: 1 query komplain baru + 1 query tagihan terlambat).
     */
    public function ringkasan(): array
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        // Query 1: Komplain berstatus 'baru' terbaru
        $komplainRows = DB::table('komplain as km')
            ->leftJoin('kamar as k', 'k.id_kamar', '=', 'km.id_kamar')
            ->where('km.status', 'baru')
            ->orderByDesc('km.tanggal_lapor')
            ->orderByDesc('km.id_komplain')
            ->get([
                'km.id_komplain',
                'km.judul',
                'km.prioritas',
                'km.tanggal_lapor',
                'k.no_kamar',
            ]);

        $komplainCount = $komplainRows->count();
        $komplainItems = $komplainRows
            ->take(5)
            ->map(fn ($row) => [
                'id_komplain' => (int) $row->id_komplain,
                'judul' => $row->judul,
                'no_kamar' => $row->no_kamar ?? '-',
                'prioritas' => $row->prioritas ?? 'sedang',
                'tanggal_lapor' => $row->tanggal_lapor
                    ? Carbon::parse($row->tanggal_lapor)->toIso8601String()
                    : null,
            ])
            ->values()
            ->all();

        // Query 2: Tagihan aktif yang sudah melewati jatuh tempo (terlama terlebih dahulu, 1 per kamar)
        $terlambatRows = DB::table('tagihan as t')
            ->join('penghunian as ph', 'ph.id_penghunian', '=', 't.id_penghunian')
            ->join('kamar as k', 'k.id_kamar', '=', 'ph.id_kamar')
            ->join('penghuni as pg', 'pg.id_penghuni', '=', 'ph.id_penghuni')
            ->where('ph.status', 'aktif')
            ->where('t.sisa_tagihan', '>', 0)
            ->whereNotNull('t.jatuh_tempo')
            ->whereDate('t.jatuh_tempo', '<', $today)
            ->orderBy('t.jatuh_tempo')
            ->orderBy('t.id_tagihan')
            ->get([
                'k.id_kamar',
                'k.no_kamar',
                'pg.nama_penghuni',
                't.jatuh_tempo',
                't.sisa_tagihan',
            ])
            ->unique('id_kamar')
            ->values();

        $terlambatCount = $terlambatRows->count();
        $terlambatItems = $terlambatRows
            ->take(5)
            ->map(fn ($row) => [
                'id_kamar' => (int) $row->id_kamar,
                'no_kamar' => $row->no_kamar ?? '-',
                'nama_penghuni' => $row->nama_penghuni ?? '-',
                'jatuh_tempo' => $row->jatuh_tempo
                    ? Carbon::parse($row->jatuh_tempo)->toDateString()
                    : null,
                'sisa_tagihan' => (float) $row->sisa_tagihan,
            ])
            ->values()
            ->all();

        return [
            'message' => 'Ringkasan notifikasi berhasil diambil.',
            'data' => [
                'total_notifikasi' => $komplainCount + $terlambatCount,
                'komplain_baru' => [
                    'count' => $komplainCount,
                    'items' => $komplainItems,
                ],
                'pembayaran_terlambat' => [
                    'count' => $terlambatCount,
                    'items' => $terlambatItems,
                ],
            ],
        ];
    }
}
