<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — CargoTrace</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md bg-white rounded-3xl shadow-xl border border-slate-200/80 p-8 space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('landing') }}" class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center font-extrabold text-lg shadow-sm">CT</div>
            <div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">CARGOTRACE</h1>
                <p class="text-xs text-slate-500">Platform Pelacakan Pengiriman Global</p>
            </div>
        </a>
        <a href="{{ route('landing') }}" class="text-xs text-slate-400 hover:text-rose-600 font-medium">&larr; Beranda</a>
    </div>

    @if($errors->any())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-rose-500 focus:border-rose-500 outline-none">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi</label>
            <input id="password" type="password" name="password" required
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-rose-500 focus:border-rose-500 outline-none">
        </div>
        <div class="flex items-center justify-between text-sm">
            <label class="inline-flex items-center gap-2 text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                Ingat saya
            </label>
            <a href="{{ route('register') }}" class="text-rose-600 hover:underline font-medium">Daftar Akun Pelanggan</a>
        </div>
        <button type="submit" class="w-full py-2.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white font-semibold text-sm shadow-sm transition">
            Masuk Sistem
        </button>
    </form>

    <div class="border-t border-slate-200 pt-4">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Akun Demo (Kata Sandi: password)</p>
        <div class="grid grid-cols-3 gap-2 text-xs">
            <button type="button" onclick="fillDemo('admin@cargotrace.test')" class="px-2 py-2 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white font-medium transition">Admin</button>
            <button type="button" onclick="fillDemo('operator@cargotrace.test')" class="px-2 py-2 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-700 text-slate-700 font-medium transition">Operator</button>
            <button type="button" onclick="fillDemo('customer@cargotrace.test')" class="px-2 py-2 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-700 text-slate-700 font-medium transition">Pelanggan</button>
        </div>
    </div>
</div>
<script>
    function fillDemo(email) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = 'password';
    }
</script>
</body>
</html>
