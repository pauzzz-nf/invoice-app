<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - InvoicePro Enterprise</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="bg-slate-950 min-h-screen flex items-center justify-center p-4 antialiased selection:bg-blue-600 selection:text-white">

    <div class="w-full max-w-md">
        <!-- Brand Header -->
        <div class="text-center mb-8">
            <div class="w-12 h-12 bg-blue-600 text-white font-mono font-bold text-lg rounded-lg mx-auto flex items-center justify-center mb-4 tracking-tighter">
                IV
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight">InvoicePro Enterprise</h1>
            <p class="text-sm text-slate-400 mt-1">Platform Manajemen & Penerbitan Faktur Standar Korporat</p>
        </div>

        <!-- Auth Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-8">
            @if($errors->any())
                <div class="mb-6 p-4 rounded-lg bg-red-950/60 border border-red-800 text-red-300 text-xs">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="space-y-5">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-300 uppercase tracking-wider mb-2">Email Bisnis</label>
                    <input type="email" name="email" value="{{ old('email', 'admin@example.com') }}" required autofocus
                        class="w-full px-3.5 py-2.5 rounded-lg bg-slate-950 border border-slate-800 text-white placeholder-slate-500 focus:outline-none focus:border-blue-500 text-sm transition-colors">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-medium text-slate-300 uppercase tracking-wider">Kata Sandi</label>
                    </div>
                    <input type="password" name="password" value="password" required
                        class="w-full px-3.5 py-2.5 rounded-lg bg-slate-950 border border-slate-800 text-white placeholder-slate-500 focus:outline-none focus:border-blue-500 text-sm transition-colors">
                </div>

                <div class="flex items-center justify-between text-xs text-slate-400 pt-1">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="rounded bg-slate-950 border-slate-700 text-blue-600 focus:ring-0">
                        <span>Ingat sesi masuk di perangkat ini</span>
                    </label>
                </div>

                <button type="submit"
                    class="w-full py-3 px-4 rounded-lg bg-blue-600 hover:bg-blue-500 active:bg-blue-700 text-white font-semibold text-sm transition-colors flex items-center justify-center gap-2">
                    Masuk ke Sistem
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </button>
            </form>

            <div class="mt-6 pt-6 border-t border-slate-800 text-center text-xs text-slate-400 space-y-1.5">
                <p class="text-slate-500">Akun Administrasi Bawaan:</p>
                <p class="font-mono text-slate-300">
                    <span class="bg-slate-950 border border-slate-800 px-2 py-0.5 rounded">admin@example.com</span>
                    <span class="text-slate-500 mx-1">/</span>
                    <span class="bg-slate-950 border border-slate-800 px-2 py-0.5 rounded">password</span>
                </p>
            </div>
        </div>
        
        <p class="text-center text-xs text-slate-600 mt-8 font-mono">
            Keamanan Tingkat Perbankan &bull; Standar Pelaporan Keuangan ISO/IEC
        </p>
    </div>

</body>
</html>
