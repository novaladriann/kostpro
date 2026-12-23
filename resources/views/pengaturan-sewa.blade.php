@extends('layouts.dashboard')

@section('title', 'Pengaturan Sewa')

@section('content')
    <section class="page-head page-head--plain">
        <span class="tile"><svg class="i"><use href="#i-gear"/></svg></span>
        <div class="page-head-text">
            <h1>Pengaturan Sewa</h1>
            <p>Atur ketentuan DP minimum untuk skema sewa tahunan.</p>
        </div>
    </section>

    <section class="card" style="padding: 24px; max-width: 520px;">
        @if (session('success'))
            <p role="status" style="margin-bottom: 12px; color: #006948; font-weight: 600;">{{ session('success') }}</p>
        @endif

        <form method="POST" action="{{ route('pengaturan-sewa.update') }}">
            @csrf
            @method('PUT')

            <label for="dp_minimum_tahunan" style="display: block; font-weight: 600; margin-bottom: 6px;">
                DP Minimum Tahunan (Rp)
            </label>
            <input
                id="dp_minimum_tahunan"
                name="dp_minimum_tahunan"
                type="number"
                step="0.01"
                min="0.01"
                required
                value="{{ old('dp_minimum_tahunan', $pengaturan->dp_minimum_tahunan ?? '') }}"
                style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 8px;"
            >
            @error('dp_minimum_tahunan')
                <p role="alert" style="color: #ba1a1a; font-size: 13px; margin-bottom: 12px;">{{ $message }}</p>
            @enderror

            <button type="submit" style="margin-top: 8px; padding: 10px 18px; border-radius: 8px; background: #006948; color: #fff; font-weight: 600;">
                Simpan Pengaturan
            </button>
        </form>
    </section>
@endsection
