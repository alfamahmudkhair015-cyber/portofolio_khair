@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page', 'dashboard')

@section('content')
<header class="sticky top-0 z-30 border-b border-white/10 bg-slate-950/90 backdrop-blur">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.25em] text-lime-300">Admin Panel</p>
            <h1 class="text-lg font-bold">Dashboard Portofolio</h1>
        </div>
        <div class="flex items-center gap-3 text-sm">
            <span id="admin-email" class="hidden text-slate-400 sm:inline"></span>
            <a href="{{ url('/') }}" target="_blank" class="rounded-lg border border-white/15 px-3 py-1.5 hover:border-lime-400">Lihat situs</a>
            <button id="logout-btn" type="button" class="rounded-lg bg-red-500/90 px-3 py-1.5 font-medium text-white hover:bg-red-500">Logout</button>
        </div>
    </div>
</header>

<main class="mx-auto max-w-6xl px-4 py-8">
    <nav class="mb-6 flex gap-2 border-b border-white/10" role="tablist" aria-label="Bagian admin">
        <button type="button" role="tab" data-tab="projects" class="tab-btn -mb-px border-b-2 px-4 py-2 text-sm font-medium">Proyek</button>
        <button type="button" role="tab" data-tab="skills" class="tab-btn -mb-px border-b-2 px-4 py-2 text-sm font-medium">Keahlian</button>
        <button type="button" role="tab" data-tab="messages" class="tab-btn -mb-px border-b-2 px-4 py-2 text-sm font-medium">
            Pesan <span id="unread-badge" class="ml-1 hidden rounded-full bg-lime-400 px-2 py-0.5 text-xs font-bold text-slate-950">0</span>
        </button>
    </nav>

    {{-- PROYEK --}}
    <section id="panel-projects" data-panel="projects">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-xl font-semibold">Kelola Proyek</h2>
            <button type="button" id="add-project" class="rounded-xl bg-lime-400 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-lime-300">+ Tambah Proyek</button>
        </div>
        <div class="overflow-x-auto rounded-2xl border border-white/10">
            <table class="w-full text-left text-sm">
                <thead class="bg-white/5 text-xs uppercase tracking-wider text-slate-400">
                    <tr><th class="px-4 py-3">Proyek</th><th class="px-4 py-3">Teknologi</th><th class="px-4 py-3">Featured</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody id="projects-body" class="divide-y divide-white/5"></tbody>
            </table>
        </div>
    </section>

    {{-- SKILL --}}
    <section id="panel-skills" data-panel="skills" class="hidden">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-xl font-semibold">Kelola Keahlian</h2>
            <button type="button" id="add-skill" class="rounded-xl bg-lime-400 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-lime-300">+ Tambah Skill</button>
        </div>
        <div class="overflow-x-auto rounded-2xl border border-white/10">
            <table class="w-full text-left text-sm">
                <thead class="bg-white/5 text-xs uppercase tracking-wider text-slate-400">
                    <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3">Level</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody id="skills-body" class="divide-y divide-white/5"></tbody>
            </table>
        </div>
    </section>

    {{-- PESAN --}}
    <section id="panel-messages" data-panel="messages" class="hidden">
        <h2 class="mb-4 text-xl font-semibold">Pesan Masuk</h2>
        <div class="overflow-x-auto rounded-2xl border border-white/10">
            <table class="w-full text-left text-sm">
                <thead class="bg-white/5 text-xs uppercase tracking-wider text-slate-400">
                    <tr><th class="px-4 py-3">Pengirim</th><th class="px-4 py-3">Subjek</th><th class="px-4 py-3">Diterima</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody id="messages-body" class="divide-y divide-white/5"></tbody>
            </table>
        </div>
    </section>
</main>

{{-- MODAL: PROYEK --}}
<div id="project-modal" class="fixed inset-0 z-40 hidden items-start justify-center overflow-y-auto bg-black/70 p-4" role="dialog" aria-modal="true" aria-labelledby="project-modal-title">
    <form id="project-form" class="my-8 w-full max-w-2xl space-y-4 rounded-2xl border border-white/10 bg-slate-900 p-6" novalidate>
        <h3 id="project-modal-title" class="text-lg font-bold">Tambah Proyek</h3>
        <input type="hidden" name="id">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="mb-1 block text-sm">Judul *</label><input name="title" class="field-input"><p class="field-err" data-err="title"></p></div>
            <div class="sm:col-span-2"><label class="mb-1 block text-sm">Slug <span class="text-slate-500">(kosongkan = otomatis)</span></label><input name="slug" class="field-input"><p class="field-err" data-err="slug"></p></div>
            <div class="sm:col-span-2"><label class="mb-1 block text-sm">Ringkasan *</label><input name="summary" class="field-input"><p class="field-err" data-err="summary"></p></div>
            <div class="sm:col-span-2"><label class="mb-1 block text-sm">Deskripsi *</label><textarea name="description" rows="4" class="field-input"></textarea><p class="field-err" data-err="description"></p></div>
            <div><label class="mb-1 block text-sm">URL Demo</label><input name="demo_url" placeholder="https://..." class="field-input"><p class="field-err" data-err="demo_url"></p></div>
            <div><label class="mb-1 block text-sm">URL GitHub</label><input name="github_url" placeholder="https://github.com/..." class="field-input"><p class="field-err" data-err="github_url"></p></div>
            <div class="sm:col-span-2"><label class="mb-1 block text-sm">URL Thumbnail</label><input name="thumbnail_url" placeholder="https://..." class="field-input"><p class="field-err" data-err="thumbnail_url"></p></div>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_featured" class="h-4 w-4 accent-lime-400"> Tandai sebagai Featured</label>
        <fieldset>
            <legend class="mb-2 text-sm">Teknologi yang dipakai</legend>
            <div id="project-skills" class="flex flex-wrap gap-2"></div>
            <p class="field-err" data-err="skill_ids"></p>
        </fieldset>
        <div class="flex justify-end gap-3 pt-2">
            <button type="button" data-close class="rounded-xl border border-white/15 px-4 py-2 text-sm hover:border-white/40">Batal</button>
            <button type="submit" class="rounded-xl bg-lime-400 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-lime-300 disabled:opacity-60">Simpan</button>
        </div>
    </form>
</div>

{{-- MODAL: SKILL --}}
<div id="skill-modal" class="fixed inset-0 z-40 hidden items-center justify-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-labelledby="skill-modal-title">
    <form id="skill-form" class="w-full max-w-md space-y-4 rounded-2xl border border-white/10 bg-slate-900 p-6" novalidate>
        <h3 id="skill-modal-title" class="text-lg font-bold">Tambah Skill</h3>
        <input type="hidden" name="id">
        <div><label class="mb-1 block text-sm">Nama *</label><input name="name" class="field-input"><p class="field-err" data-err="name"></p></div>
        <div><label class="mb-1 block text-sm">Kategori *</label>
            <select name="category" class="field-input"><option>Frontend</option><option>Backend</option><option>Database</option><option>Tools</option></select>
            <p class="field-err" data-err="category"></p></div>
        <div><label class="mb-1 block text-sm">Level *</label>
            <select name="level" class="field-input"><option>Beginner</option><option selected>Intermediate</option><option>Advanced</option></select>
            <p class="field-err" data-err="level"></p></div>
        <div class="flex justify-end gap-3 pt-2">
            <button type="button" data-close class="rounded-xl border border-white/15 px-4 py-2 text-sm hover:border-white/40">Batal</button>
            <button type="submit" class="rounded-xl bg-lime-400 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-lime-300 disabled:opacity-60">Simpan</button>
        </div>
    </form>
</div>

{{-- MODAL: BACA PESAN --}}
<div id="message-modal" class="fixed inset-0 z-40 hidden items-center justify-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-labelledby="message-modal-title">
    <div class="w-full max-w-lg space-y-3 rounded-2xl border border-white/10 bg-slate-900 p-6">
        <h3 id="message-modal-title" class="text-lg font-bold"></h3>
        <p id="message-meta" class="text-xs text-slate-400"></p>
        <p id="message-body" class="whitespace-pre-wrap rounded-xl bg-white/5 p-4 text-sm"></p>
        <div class="flex justify-end"><button type="button" data-close class="rounded-xl border border-white/15 px-4 py-2 text-sm hover:border-white/40">Tutup</button></div>
    </div>
</div>

{{-- MODAL: KONFIRMASI HAPUS (pengganti confirm() bawaan browser) --}}
<div id="confirm-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-4" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title">
    <div class="w-full max-w-sm space-y-4 rounded-2xl border border-red-400/30 bg-slate-900 p-6">
        <h3 id="confirm-title" class="text-lg font-bold">Hapus data?</h3>
        <p id="confirm-text" class="text-sm text-slate-300"></p>
        <div class="flex justify-end gap-3">
            <button type="button" data-close class="rounded-xl border border-white/15 px-4 py-2 text-sm hover:border-white/40">Batal</button>
            <button type="button" id="confirm-yes" class="rounded-xl bg-red-500 px-4 py-2 text-sm font-semibold text-white hover:bg-red-400 disabled:opacity-60">Ya, hapus</button>
        </div>
    </div>
</div>
@endsection
