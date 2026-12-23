<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Penghuni - KOSTPRO</title>
</head>
<body style="font-family: system-ui, sans-serif; margin: 40px auto; max-width: 560px; padding: 0 16px; color: #0f172a;">
    <main>
        <h1>KOSTPRO — Portal Penghuni</h1>
        <p>Halo, {{ auth()->user()->name }}. Halaman portal penghuni sedang dalam pengembangan.</p>
        <form method="POST" action="{{ route('logout') }}" style="margin-top: 20px;">
            @csrf
            <button type="submit" style="padding: 8px 16px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; cursor: pointer;">
                Keluar
            </button>
        </form>
    </main>
</body>
</html>
