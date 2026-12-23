<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Komplain extends Model
{
    public const KATEGORI_LIST = [
        'fasilitas',
        'listrik',
        'air',
        'kebersihan',
        'keamanan',
        'lainnya',
    ];

    public const PRIORITAS_LIST = [
        'rendah',
        'sedang',
        'tinggi',
    ];

    public const STATUS_LIST = [
        'baru',
        'diproses',
        'selesai',
        'ditolak',
    ];

    protected $table = 'komplain';

    protected $primaryKey = 'id_komplain';

    protected $fillable = [
        'id_kamar',
        'id_penghuni',
        'judul',
        'kategori',
        'deskripsi',
        'prioritas',
        'status',
        'catatan_penanganan',
        'tanggal_lapor',
        'tanggal_selesai',
    ];

    protected $casts = [
        'tanggal_lapor' => 'datetime',
        'tanggal_selesai' => 'datetime',
    ];

    public function kamar()
    {
        return $this->belongsTo(Kamar::class, 'id_kamar', 'id_kamar');
    }

    public function penghuni()
    {
        return $this->belongsTo(Penghuni::class, 'id_penghuni', 'id_penghuni');
    }
}
