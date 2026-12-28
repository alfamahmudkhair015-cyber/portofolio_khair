/**
 * ADMIN PANEL (Lat-7)
 * Autentikasi Bearer token (Laravel Sanctum) + CRUD proyek, skill, dan pesan lewat fetch().
 * Token disimpan di localStorage; setiap respons 401 otomatis mengeluarkan admin ke halaman login.
 */
(() => {
    "use strict";

    const API = "/api";
    const TOKEN_KEY = "admin_token";
    const LOGIN_URL = "/admin/login";
    const DASHBOARD_URL = "/admin/dashboard";

    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

    /* ---------------- Utilitas ---------------- */

    function esc(value) {
        return String(value ?? "")
            .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
    }

    const store = {
        get() { try { return localStorage.getItem(TOKEN_KEY); } catch { return null; } },
        set(v) { try { localStorage.setItem(TOKEN_KEY, v); } catch { /* storage diblokir */ } },
        clear() { try { localStorage.removeItem(TOKEN_KEY); } catch { /* abaikan */ } },
    };

    function formatDateTime(iso) {
        const d = new Date(iso);
        return Number.isNaN(d.getTime())
            ? ""
            : new Intl.DateTimeFormat("id-ID", { dateStyle: "medium", timeStyle: "short" }).format(d);
    }

    /** Pembungkus fetch: header Bearer otomatis, JSON in/out, 401 -> logout paksa. */
    async function api(path, { method = "GET", body } = {}) {
        const headers = { Accept: "application/json" };
        const token = store.get();
        if (token) headers.Authorization = `Bearer ${token}`;
        if (body !== undefined) headers["Content-Type"] = "application/json";

        const response = await fetch(API + path, {
            method,
            headers,
            body: body !== undefined ? JSON.stringify(body) : undefined,
        });
        const data = await response.json().catch(() => null);

        if (response.status === 401 && !path.startsWith("/login")) {
            store.clear();
            window.location.assign(LOGIN_URL);
            throw new Error("Sesi berakhir");
        }
        return { status: response.status, ok: response.ok, data };
    }

    function toast(message, type = "success") {
        let host = $("#toast-host");
        if (!host) {
            host = document.createElement("div");
            host.id = "toast-host";
            host.className = "pointer-events-none fixed right-4 top-4 z-[100] flex w-[min(92vw,22rem)] flex-col gap-3";
            host.setAttribute("role", "status");
            document.body.appendChild(host);
        }
        const el = document.createElement("div");
        el.className =
            "pointer-events-auto rounded-xl border px-4 py-3 text-sm text-white shadow-xl " +
            (type === "success" ? "border-emerald-400/40 bg-emerald-600/95" : "border-red-400/40 bg-red-600/95");
        el.textContent = (type === "success" ? "✓ " : "⚠ ") + message;
        host.appendChild(el);
        setTimeout(() => el.remove(), 4000);
    }

    function openModal(modal) { modal.classList.remove("hidden"); modal.classList.add("flex"); }
    function closeModal(modal) { modal.classList.add("hidden"); modal.classList.remove("flex"); }

    function clearErrors(form) { $$("[data-err]", form).forEach((el) => (el.textContent = "")); }

    function showErrors(form, errors = {}) {
        Object.entries(errors).forEach(([field, messages]) => {
            // "skill_ids.0" -> tampilkan di "skill_ids"
            const key = field.split(".")[0];
            const holder = $(`[data-err="${key}"]`, form);
            if (holder && !holder.textContent) holder.textContent = Array.isArray(messages) ? messages[0] : String(messages);
        });
    }

    /* ---------------- Halaman LOGIN ---------------- */

    function initLogin() {
        if (store.get()) return window.location.replace(DASHBOARD_URL); // dashboard memvalidasi token

        const form = $("#login-form");
        const button = $("#login-btn");
        const banner = $("#login-error");

        form.addEventListener("submit", async (event) => {
            event.preventDefault();
            clearErrors(form);
            banner.classList.add("hidden");
            button.disabled = true;
            button.textContent = "Memproses...";

            try {
                const { status, data } = await api("/login", {
                    method: "POST",
                    body: { email: form.elements.email.value.trim(), password: form.elements.password.value },
                });

                if (status === 200) {
                    store.set(data.data.token);
                    window.location.assign(DASHBOARD_URL);
                    return;
                }
                if (status === 422) {
                    showErrors(form, data?.errors);
                } else {
                    banner.textContent =
                        status === 429
                            ? "Terlalu banyak percobaan login. Tunggu satu menit lalu coba lagi."
                            : data?.message || "Login gagal. Coba lagi.";
                    banner.classList.remove("hidden");
                }
            } catch {
                banner.textContent = "Tidak dapat terhubung ke server.";
                banner.classList.remove("hidden");
            } finally {
                button.disabled = false;
                button.textContent = "Masuk";
            }
        });
    }

    /* ---------------- Halaman DASHBOARD ---------------- */

    const state = { projects: [], skills: [], messages: [] };
    let confirmAction = null;

    function switchTab(name) {
        $$("[data-tab]").forEach((btn) => btn.setAttribute("aria-selected", String(btn.dataset.tab === name)));
        $$("[data-panel]").forEach((panel) => panel.classList.toggle("hidden", panel.dataset.panel !== name));
    }

    const emptyRow = (cols, text) => `<tr><td colspan="${cols}" class="px-4 py-8 text-center text-slate-400">${esc(text)}</td></tr>`;
    const btn = (action, id, label, tone = "") =>
        `<button type="button" data-action="${action}" data-id="${id}" class="rounded-lg border border-white/15 px-3 py-1 text-xs hover:border-lime-400 ${tone}">${label}</button>`;

    /* --- Proyek --- */
    function renderProjects() {
        const body = $("#projects-body");
        if (state.projects.length === 0) return (body.innerHTML = emptyRow(4, "Belum ada proyek. Klik “Tambah Proyek”."));

        body.innerHTML = state.projects
            .map((p) => `
                <tr>
                    <td class="px-4 py-3"><div class="font-medium">${esc(p.title)}</div><div class="text-xs text-slate-500">/${esc(p.slug)}</div></td>
                    <td class="px-4 py-3"><div class="flex flex-wrap gap-1">${
                        p.skills.map((s) => `<span class="rounded-full bg-white/10 px-2 py-0.5 text-xs">${esc(s.name)}</span>`).join("") || '<span class="text-slate-500">-</span>'
                    }</div></td>
                    <td class="px-4 py-3">${p.is_featured ? '<span class="rounded-full bg-lime-400/20 px-2 py-0.5 text-xs text-lime-300">Featured</span>' : '<span class="text-slate-500">-</span>'}</td>
                    <td class="px-4 py-3 text-right space-x-2">${btn("edit-project", p.id, "Edit")}${btn("delete-project", p.id, "Hapus", "text-red-300 hover:border-red-400")}</td>
                </tr>`)
            .join("");
    }

    async function loadProjects() {
        const { data } = await api("/admin/projects");
        state.projects = data?.data ?? [];
        renderProjects();
    }

    function renderSkillCheckboxes(selected = []) {
        $("#project-skills").innerHTML =
            state.skills
                .map((s) => `
                    <label class="flex cursor-pointer items-center gap-2 rounded-full border border-white/15 px-3 py-1 text-xs hover:border-lime-400">
                        <input type="checkbox" name="skill_ids" value="${s.id}" class="accent-lime-400" ${selected.includes(s.id) ? "checked" : ""}>
                        ${esc(s.name)}
                    </label>`)
                .join("") || '<span class="text-xs text-slate-500">Belum ada skill. Tambahkan di tab Keahlian.</span>';
    }

    function openProjectForm(project = null) {
        const form = $("#project-form");
        form.reset();
        clearErrors(form);
        $("#project-modal-title").textContent = project ? "Edit Proyek" : "Tambah Proyek";
        form.elements.id.value = project?.id ?? "";

        ["title", "slug", "summary", "description", "demo_url", "github_url", "thumbnail_url"].forEach((f) => {
            form.elements[f].value = project?.[f] ?? "";
        });
        form.elements.is_featured.checked = Boolean(project?.is_featured);
        renderSkillCheckboxes(project?.skill_ids ?? []);
        openModal($("#project-modal"));
        form.elements.title.focus();
    }

    async function submitProject(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const submit = $("button[type=submit]", form);
        clearErrors(form);

        const id = form.elements.id.value;
        const payload = {
            title: form.elements.title.value.trim(),
            summary: form.elements.summary.value.trim(),
            description: form.elements.description.value.trim(),
            demo_url: form.elements.demo_url.value.trim() || null,
            github_url: form.elements.github_url.value.trim() || null,
            thumbnail_url: form.elements.thumbnail_url.value.trim() || null,
            is_featured: form.elements.is_featured.checked,
            skill_ids: $$("input[name=skill_ids]:checked", form).map((c) => Number(c.value)),
        };
        const slug = form.elements.slug.value.trim();
        if (slug) payload.slug = slug;

        submit.disabled = true;
        try {
            const { status, data } = await api(id ? `/admin/projects/${id}` : "/admin/projects", {
                method: id ? "PUT" : "POST",
                body: payload,
            });
            if (status === 200 || status === 201) {
                closeModal($("#project-modal"));
                toast(data.message);
                await loadProjects();
            } else if (status === 422) {
                showErrors(form, data?.errors);
            } else {
                toast(data?.message || "Gagal menyimpan proyek.", "error");
            }
        } finally {
            submit.disabled = false;
        }
    }

    /* --- Skill --- */
    function renderSkills() {
        const body = $("#skills-body");
        if (state.skills.length === 0) return (body.innerHTML = emptyRow(4, "Belum ada skill."));

        body.innerHTML = state.skills
            .map((s) => `
                <tr>
                    <td class="px-4 py-3 font-medium">${esc(s.name)}</td>
                    <td class="px-4 py-3">${esc(s.category)}</td>
                    <td class="px-4 py-3">${esc(s.level)}</td>
                    <td class="px-4 py-3 text-right space-x-2">${btn("edit-skill", s.id, "Edit")}${btn("delete-skill", s.id, "Hapus", "text-red-300 hover:border-red-400")}</td>
                </tr>`)
            .join("");
    }

    async function loadSkills() {
        const { data } = await api("/admin/skills");
        state.skills = data?.data ?? [];
        renderSkills();
    }

    function openSkillForm(skill = null) {
        const form = $("#skill-form");
        form.reset();
        clearErrors(form);
        $("#skill-modal-title").textContent = skill ? "Edit Skill" : "Tambah Skill";
        form.elements.id.value = skill?.id ?? "";
        form.elements.name.value = skill?.name ?? "";
        form.elements.category.value = skill?.category ?? "Frontend";
        form.elements.level.value = skill?.level ?? "Intermediate";
        openModal($("#skill-modal"));
        form.elements.name.focus();
    }

    async function submitSkill(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const submit = $("button[type=submit]", form);
        clearErrors(form);

        const id = form.elements.id.value;
        submit.disabled = true;
        try {
            const { status, data } = await api(id ? `/admin/skills/${id}` : "/admin/skills", {
                method: id ? "PUT" : "POST",
                body: {
                    name: form.elements.name.value.trim(),
                    category: form.elements.category.value,
                    level: form.elements.level.value,
                },
            });
            if (status === 200 || status === 201) {
                closeModal($("#skill-modal"));
                toast(data.message);
                await Promise.all([loadSkills(), loadProjects()]);
            } else if (status === 422) {
                showErrors(form, data?.errors);
            } else {
                toast(data?.message || "Gagal menyimpan skill.", "error");
            }
        } finally {
            submit.disabled = false;
        }
    }

    /* --- Pesan --- */
    function renderMessages(unread) {
        const body = $("#messages-body");
        const badge = $("#unread-badge");
        badge.textContent = unread;
        badge.classList.toggle("hidden", !unread);

        if (state.messages.length === 0) return (body.innerHTML = emptyRow(5, "Belum ada pesan masuk."));

        body.innerHTML = state.messages
            .map((m) => `
                <tr class="${m.is_read ? "" : "bg-lime-400/5"}">
                    <td class="px-4 py-3"><div class="${m.is_read ? "" : "font-semibold"}">${esc(m.sender_name)}</div><div class="text-xs text-slate-500">${esc(m.sender_email)}</div></td>
                    <td class="px-4 py-3">${esc(m.subject)}</td>
                    <td class="px-4 py-3 text-xs text-slate-400">${esc(formatDateTime(m.created_at))}</td>
                    <td class="px-4 py-3">${m.is_read ? '<span class="text-slate-500">Dibaca</span>' : '<span class="rounded-full bg-lime-400 px-2 py-0.5 text-xs font-bold text-slate-950">Baru</span>'}</td>
                    <td class="px-4 py-3 text-right space-x-2">${btn("read-message", m.id, "Baca")}${btn("delete-message", m.id, "Hapus", "text-red-300 hover:border-red-400")}</td>
                </tr>`)
            .join("");
    }

    async function loadMessages() {
        const { data } = await api("/admin/messages");
        state.messages = data?.data ?? [];
        renderMessages(data?.unread ?? 0);
    }

    async function readMessage(id) {
        const message = state.messages.find((m) => m.id === id);
        if (!message) return;

        $("#message-modal-title").textContent = message.subject;
        $("#message-meta").textContent = `${message.sender_name} <${message.sender_email}> · ${formatDateTime(message.created_at)}`;
        $("#message-body").textContent = message.body; // textContent: aman dari XSS
        openModal($("#message-modal"));

        if (!message.is_read) {
            await api(`/admin/messages/${id}/read`, { method: "PATCH" });
            await loadMessages();
        }
    }

    /* --- Hapus (modal konfirmasi) --- */
    function askDelete(text, action) {
        $("#confirm-text").textContent = text;
        confirmAction = action;
        openModal($("#confirm-modal"));
    }

    async function runDelete() {
        const yes = $("#confirm-yes");
        if (!confirmAction) return;
        yes.disabled = true;
        try {
            const { ok, data } = await confirmAction();
            closeModal($("#confirm-modal"));
            toast(ok ? data.message : data?.message || "Gagal menghapus.", ok ? "success" : "error");
        } finally {
            yes.disabled = false;
            confirmAction = null;
        }
    }

    /* --- Inisialisasi dashboard --- */
    async function initDashboard() {
        if (!store.get()) return window.location.replace(LOGIN_URL);

        switchTab("projects");

        $$("[data-tab]").forEach((b) => b.addEventListener("click", () => switchTab(b.dataset.tab)));
        $$("[data-close]").forEach((b) => b.addEventListener("click", () => closeModal(b.closest("[role=dialog],[role=alertdialog]"))));
        $$("[role=dialog],[role=alertdialog]").forEach((m) =>
            m.addEventListener("click", (e) => { if (e.target === m) closeModal(m); })
        );
        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape") $$("[role=dialog],[role=alertdialog]").forEach(closeModal);
        });

        $("#add-project").addEventListener("click", () => openProjectForm());
        $("#add-skill").addEventListener("click", () => openSkillForm());
        $("#project-form").addEventListener("submit", submitProject);
        $("#skill-form").addEventListener("submit", submitSkill);
        $("#confirm-yes").addEventListener("click", runDelete);

        $("#logout-btn").addEventListener("click", async () => {
            try { await api("/logout", { method: "POST" }); } catch { /* token mungkin sudah tidak valid */ }
            store.clear();
            window.location.assign(LOGIN_URL);
        });

        // Delegasi event untuk tombol aksi di semua tabel
        document.addEventListener("click", (e) => {
            const target = e.target.closest("[data-action]");
            if (!target) return;
            const id = Number(target.dataset.id);

            switch (target.dataset.action) {
                case "edit-project":
                    return openProjectForm(state.projects.find((p) => p.id === id));
                case "delete-project": {
                    const p = state.projects.find((x) => x.id === id);
                    return askDelete(`Proyek “${p.title}” akan dihapus permanen.`, async () => {
                        const r = await api(`/admin/projects/${id}`, { method: "DELETE" });
                        if (r.ok) await loadProjects();
                        return r;
                    });
                }
                case "edit-skill":
                    return openSkillForm(state.skills.find((s) => s.id === id));
                case "delete-skill": {
                    const s = state.skills.find((x) => x.id === id);
                    return askDelete(`Skill “${s.name}” akan dihapus dari semua proyek.`, async () => {
                        const r = await api(`/admin/skills/${id}`, { method: "DELETE" });
                        if (r.ok) await Promise.all([loadSkills(), loadProjects()]);
                        return r;
                    });
                }
                case "read-message":
                    return readMessage(id);
                case "delete-message":
                    return askDelete("Pesan ini akan dihapus permanen.", async () => {
                        const r = await api(`/admin/messages/${id}`, { method: "DELETE" });
                        if (r.ok) await loadMessages();
                        return r;
                    });
            }
        });

        try {
            const me = await api("/me");
            if (me.ok) {
                const label = $("#admin-email");
                label.textContent = me.data.data.email;
                label.classList.remove("hidden");
            }
            await loadSkills(); // skill dibutuhkan form proyek
            await Promise.all([loadProjects(), loadMessages()]);
        } catch (error) {
            if (error.message !== "Sesi berakhir") toast("Gagal memuat data admin.", "error");
        }
    }

    /* ---------------- Mulai ---------------- */
    const page = document.body.dataset.page;
    const start = () => (page === "login" ? initLogin() : page === "dashboard" ? initDashboard() : null);
    document.readyState === "loading" ? document.addEventListener("DOMContentLoaded", start) : start();
})();
