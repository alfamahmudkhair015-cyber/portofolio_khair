@extends('layouts.admin')

@section('title', 'Login Admin')
@section('page', 'login')

@section('content')
<main class="flex min-h-screen items-center justify-center px-4">
    <div class="w-full max-w-md rounded-2xl border border-white/10 bg-white/5 p-8 shadow-2xl backdrop-blur">
        <p class="text-xs font-semibold uppercase tracking-[0.25em] text-lime-300">Admin Panel</p>
        <h1 class="mt-2 text-2xl font-bold">Masuk untuk mengelola portofolio</h1>
        <p class="mt-1 text-sm text-slate-400">Gunakan akun administrator yang terdaftar.</p>

        <form id="login-form" class="mt-6 space-y-4" novalidate>
            <div>
                <label for="email" class="mb-1 block text-sm font-medium">Email</label>
                <input id="email" name="email" type="email" required autocomplete="username"
                       class="w-full rounded-xl border border-white/15 bg-slate-900 px-4 py-2.5 text-sm outline-none focus:border-lime-400 focus:ring-2 focus:ring-lime-400/30">
                <p class="mt-1 min-h-4 text-xs text-red-400" data-err="email"></p>
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full rounded-xl border border-white/15 bg-slate-900 px-4 py-2.5 text-sm outline-none focus:border-lime-400 focus:ring-2 focus:ring-lime-400/30">
                <p class="mt-1 min-h-4 text-xs text-red-400" data-err="password"></p>
            </div>

            <p id="login-error" class="hidden rounded-lg border border-red-400/40 bg-red-500/10 px-3 py-2 text-sm text-red-300" role="alert"></p>

            <button id="login-btn" type="submit"
                    class="w-full rounded-xl bg-lime-400 px-4 py-2.5 text-sm font-semibold text-slate-950 transition hover:bg-lime-300 disabled:cursor-not-allowed disabled:opacity-60">
                Masuk
            </button>
        </form>

        <a href="{{ url('/') }}" class="mt-6 block text-center text-xs text-slate-400 hover:text-lime-300">← Kembali ke portofolio</a>
    </div>
</main>
@endsection
