<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('komplain', function (Blueprint $table) {
            $table->id('id_komplain');

            $table->foreignId('id_kamar')
                ->constrained('kamar', 'id_kamar')
                ->cascadeOnDelete();

            $table->foreignId('id_penghuni')
                ->nullable()
                ->constrained('penghuni', 'id_penghuni')
                ->nullOnDelete();

            $table->string('judul', 150);
            $table->string('kategori', 40);
            $table->text('deskripsi');
            $table->string('prioritas', 20)->default('sedang');
            $table->string('status', 20)->default('baru');
            $table->text('catatan_penanganan')->nullable();
            $table->timestamp('tanggal_lapor')->useCurrent();
            $table->timestamp('tanggal_selesai')->nullable();
            $table->timestamps();

            $table->index('id_kamar');
            $table->index(['status', 'prioritas']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('komplain');
    }
};
