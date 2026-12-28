/**
 * PORTFOLIO FETCH ENGINE (Lat-6)
 * Mengambil data dari REST API Laravel (/api/portfolio/*) dengan fetch() async/await,
 * lalu merender ke DOM. Pola UX: Skeleton -> Data | Empty state | Error + tombol coba lagi.
 */
(() => {
    "use strict";

    const API_BASE_URL = "/api/portfolio";
    const REQUEST_TIMEOUT_MS = 10000;

    const $ = (selector, root = document) => root.querySelector(selector);

    /* ------------------------------------------------------------------
     * Helper keamanan & utilitas
     * ------------------------------------------------------------------ */

    /** Escape HTML: SEMUA teks dari API wajib lewat sini sebelum masuk innerHTML (anti XSS). */
    function esc(value) {
        return String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    /** Hanya izinkan URL http/https (tolak javascript:, data:, dll). Mengembalikan '' jika tidak aman. */
    function safeUrl(url) {
        try {
            const u = new URL(url, window.location.origin);
            return u.protocol === "http:" || u.protocol === "https:" ? u.href : "";
        } catch {
            return "";
        }
    }

    /** Debounce: tunda eksekusi sampai pengguna berhenti mengetik. */
    function debounce(fn, delay = 300) {
        let timer;
        return (...args) => {
            clearTimeout(timer);
            timer = setTimeout(() => fn(...args), delay);
        };
    }

    function formatDate(iso, withDay = false) {
        if (!iso) return "";
        const date = new Date(iso + "T00:00:00");
        if (Number.isNaN(date.getTime())) return iso;
        return new Intl.DateTimeFormat("id-ID", {
            month: "short",
            year: "numeric",
            ...(withDay ? { day: "numeric" } : {}),
        }).format(date);
    }

    /** fetch JSON dengan timeout + penanganan error HTTP yang seragam. */
    async function fetchJson(path, options = {}) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

        try {
            const response = await fetch(path, {
                ...options,
                signal: controller.signal,
                headers: { Accept: "application/json", ...(options.headers || {}) },
            });
            const body = await response.json().catch(() => null);
            return { response, body };
        } finally {
            clearTimeout(timer);
        }
    }

    async function getApi(endpoint) {
        const { response, body } = await fetchJson(`${API_BASE_URL}${endpoint}`);
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return body?.data ?? [];
    }

    /* ------------------------------------------------------------------
     * Komponen UI: skeleton, empty state, error state, toast
     * ------------------------------------------------------------------ */

    function skeleton(type) {
        const bar = "rounded bg-white/10";
        if (type === "skill") {
            return `<li class="animate-pulse" aria-hidden="true"><span class="h-9 w-9 rounded-full bg-white/10"></span><span class="h-4 w-20 ${bar}"></span></li>`;
        }
        if (type === "timeline") {
            return `<li class="animate-pulse" aria-hidden="true"><div class="h-3 w-24 ${bar}"></div><div class="mt-3 h-5 w-2/3 ${bar}"></div><div class="mt-3 h-3 w-full ${bar}"></div></li>`;
        }
        if (type === "cert") {
            return `<div class="animate-pulse rounded-2xl border border-white/10 p-5" aria-hidden="true"><div class="h-5 w-3/4 ${bar}"></div><div class="mt-3 h-3 w-1/2 ${bar}"></div><div class="mt-4 h-3 w-1/3 ${bar}"></div></div>`;
        }
        return `<article class="pcard animate-pulse" aria-hidden="true"><div class="pcard__visual"><div class="h-full min-h-40 w-full bg-white/10"></div></div><div class="pcard__body"><div class="space-y-3"><div class="h-5 w-2/3 ${bar}"></div><div class="h-3 w-full ${bar}"></div><div class="h-3 w-4/5 ${bar}"></div></div></div></article>`;
    }

    function showSkeleton(container, type, count) {
        container.setAttribute("aria-busy", "true");
        container.innerHTML = Array.from({ length: count }, () => skeleton(type)).join("");
    }

    function showEmpty(container, text) {
        container.removeAttribute("aria-busy");
        container.innerHTML = `<p class="col-span-full py-6 text-center opacity-70">${esc(text)}</p>`;
    }

    function showError(container, text, retry) {
        container.removeAttribute("aria-busy");
        container.innerHTML = `
            <div class="col-span-full rounded-2xl border border-red-400/30 bg-red-500/10 p-6 text-center" role="alert">
                <p class="font-medium">${esc(text)}</p>
                <button type="button" class="btn btn--lime mt-4" data-retry>Coba lagi</button>
            </div>`;
        $("[data-retry]", container)?.addEventListener("click", retry);
    }

    /** Notifikasi toast (sukses / error) di pojok kanan atas. */
    function toast(message, type = "success") {
        let host = $("#toast-host");
        if (!host) {
            host = document.createElement("div");
            host.id = "toast-host";
            host.className = "pointer-events-none fixed right-4 top-20 z-[100] flex w-[min(92vw,22rem)] flex-col gap-3";
            host.setAttribute("role", "status");
            host.setAttribute("aria-live", "polite");
            document.body.appendChild(host);
        }

        const isOk = type === "success";
        const el = document.createElement("div");
        el.className =
            "pointer-events-auto rounded-xl border px-4 py-3 text-sm shadow-xl backdrop-blur transition duration-300 " +
            (isOk
                ? "border-emerald-400/40 bg-emerald-500/90 text-white"
                : "border-red-400/40 bg-red-600/90 text-white");
        el.textContent = (isOk ? "✓ " : "⚠ ") + message;
        host.appendChild(el);

        setTimeout(() => {
            el.style.opacity = "0";
            el.style.transform = "translateY(-6px)";
            setTimeout(() => el.remove(), 300);
        }, 4500);
    }

    /* ------------------------------------------------------------------
     * 1. SKILLS
     * ------------------------------------------------------------------ */

    function skillIconSlug(name) {
        return String(name).toLowerCase().replace(/\.js$/, "dotjs").replace(/[^a-z0-9]/g, "");
    }

    async function loadSkills() {
        const container = $("#skills-container");
        if (!container) return;

        showSkeleton(container, "skill", 8);

        try {
            const skills = await getApi("/skills");
            if (skills.length === 0) return showEmpty(container, "Belum ada keahlian di database.");

            container.removeAttribute("aria-busy");
            container.innerHTML = skills
                .map(
                    (skill) => `
                    <li title="${esc(skill.category)} · ${esc(skill.level)}">
                        <img src="https://cdn.simpleicons.org/${esc(skillIconSlug(skill.name))}/ffffff" alt="" width="34" height="34" loading="lazy" onerror="this.style.visibility='hidden'">
                        <span>${esc(skill.name)}</span>
                    </li>`
                )
                .join("");
        } catch (error) {
            console.error("loadSkills:", error);
            showError(container, "Gagal memuat keahlian. Periksa koneksi internetmu.", loadSkills);
        }
    }

    /* ------------------------------------------------------------------
     * 2. PROJECTS (+ pencarian debounced di sisi klien)
     * ------------------------------------------------------------------ */

    let allProjects = [];

    function projectCard(project, index) {
        const href = safeUrl(project.demo_url) || safeUrl(project.repo_url);
        const initials = String(project.title)
            .split(/\s+/)
            .slice(0, 2)
            .map((word) => word.charAt(0))
            .join("")
            .toUpperCase();
        const tags = (project.skills || []).map((skill) => `<li>${esc(skill.name)}</li>`).join("");
        const featured = project.is_featured
            ? `<span class="absolute left-3 top-3 rounded-full bg-lime-400 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-black">Featured</span>`
            : "";
        const visual = safeUrl(project.thumbnail_url)
            ? `<img src="${esc(safeUrl(project.thumbnail_url))}" alt="Tampilan ${esc(project.title)}" loading="lazy" class="h-full w-full object-cover">`
            : `<div class="flex h-full min-h-40 w-full items-center justify-center bg-gradient-to-br from-lime-400/20 to-sky-500/10 text-5xl font-extrabold tracking-tight text-lime-300/90">${esc(initials)}</div>`;

        const go = href
            ? `<a href="${esc(href)}" target="_blank" rel="noopener noreferrer" class="pcard__go" aria-label="Buka ${esc(project.title)}"><svg class="ico"><use href="#i-arrow"/></svg></a>`
            : `<span class="pcard__go is-off" title="Link belum diisi" aria-hidden="true"><svg class="ico"><use href="#i-arrow"/></svg></span>`;

        return `
            <article class="pcard reveal show" style="--d: ${index * 0.06}s">
                <div class="pcard__visual relative">${featured}${visual}</div>
                <div class="pcard__body">
                    <div>
                        <h3>${esc(project.title)}</h3>
                        <p>${esc(project.summary || project.description)}</p>
                    </div>
                    <ul class="tags">${tags}</ul>
                </div>
                ${go}
            </article>`;
    }

    function renderProjects(list) {
        const container = $("#projects-container");
        if (!container) return;

        container.removeAttribute("aria-busy");
        if (list.length === 0) {
            const keyword = $("#search-project")?.value.trim();
            return showEmpty(
                container,
                keyword ? `Tidak ada proyek yang cocok dengan "${keyword}".` : "Belum ada proyek di database."
            );
        }
        container.innerHTML = list.map(projectCard).join("");
    }

    function filterProjects() {
        const keyword = ($("#search-project")?.value || "").trim().toLowerCase();
        if (!keyword) return renderProjects(allProjects);

        renderProjects(
            allProjects.filter((project) => {
                const haystack = [project.title, project.summary, ...(project.skills || []).map((s) => s.name)]
                    .join(" ")
                    .toLowerCase();
                return haystack.includes(keyword);
            })
        );
    }

    async function loadProjects() {
        const container = $("#projects-container");
        if (!container) return;

        showSkeleton(container, "project", 3);

        try {
            allProjects = await getApi("/projects");
            filterProjects();
        } catch (error) {
            console.error("loadProjects:", error);
            showError(container, "Gagal memuat proyek. Periksa koneksi internetmu.", loadProjects);
        }
    }

    /* ------------------------------------------------------------------
     * 3. EXPERIENCES & CERTIFICATES
     * ------------------------------------------------------------------ */

    async function loadExperiences() {
        const container = $("#experience-container");
        if (!container) return;

        showSkeleton(container, "timeline", 2);

        try {
            const items = await getApi("/experiences");
            if (items.length === 0) return showEmpty(container, "Belum ada pengalaman di database.");

            container.removeAttribute("aria-busy");
            container.innerHTML = items
                .map((item) => {
                    const period = item.is_current
                        ? `${formatDate(item.start_date)} - Sekarang`
                        : `${formatDate(item.start_date)}${item.end_date ? " - " + formatDate(item.end_date) : ""}`;
                    return `
                    <li>
                        <span class="timeline__dot"></span>
                        <p class="timeline__year">${esc(period)}</p>
                        <h3>${esc(item.title)}</h3>
                        <p><strong>${esc(item.organization)}</strong> · ${esc(item.type)}</p>
                        ${item.description ? `<p>${esc(item.description)}</p>` : ""}
                    </li>`;
                })
                .join("");
        } catch (error) {
            console.error("loadExperiences:", error);
            showError(container, "Gagal memuat pengalaman.", loadExperiences);
        }
    }

    async function loadCertificates() {
        const container = $("#certificates-container");
        if (!container) return;

        showSkeleton(container, "cert", 3);

        try {
            const items = await getApi("/certificates");
            if (items.length === 0) return showEmpty(container, "Belum ada sertifikat di database.");

            container.removeAttribute("aria-busy");
            container.innerHTML = items
                .map((cert) => {
                    const link = safeUrl(cert.credential_url);
                    return `
                    <article class="rounded-2xl border border-white/10 bg-white/5 p-5 transition hover:-translate-y-1 hover:border-lime-400/40">
                        <h3 class="text-lg font-semibold">${esc(cert.title)}</h3>
                        <p class="mt-1 text-sm opacity-80">${esc(cert.issuer)}</p>
                        <p class="mt-3 text-xs uppercase tracking-wider opacity-60">${esc(formatDate(cert.issued_date, true))}</p>
                        ${cert.description ? `<p class="mt-3 text-sm opacity-80">${esc(cert.description)}</p>` : ""}
                        ${link ? `<a href="${esc(link)}" target="_blank" rel="noopener noreferrer" class="link mt-4 inline-flex">Lihat kredensial <svg class="ico"><use href="#i-arrow"/></svg></a>` : ""}
                    </article>`;
                })
                .join("");
        } catch (error) {
            console.error("loadCertificates:", error);
            showError(container, "Gagal memuat sertifikat.", loadCertificates);
        }
    }

    /* ------------------------------------------------------------------
     * 4. FORM KONTAK: POST fetch + validasi 422 inline + toast
     * ------------------------------------------------------------------ */

    function clearFormErrors(form) {
        form.querySelectorAll("[data-error-for]").forEach((el) => (el.textContent = ""));
        form.querySelectorAll("[aria-invalid]").forEach((el) => el.removeAttribute("aria-invalid"));
    }

    function showFieldErrors(form, errors) {
        let first = null;
        Object.entries(errors).forEach(([field, messages]) => {
            const holder = form.querySelector(`[data-error-for="${CSS.escape(field)}"]`);
            const input = form.elements[field];
            if (holder) holder.textContent = Array.isArray(messages) ? messages[0] : String(messages);
            if (input) {
                input.setAttribute("aria-invalid", "true");
                first = first || input;
            }
        });
        first?.focus();
    }

    function setSending(button, sending) {
        button.disabled = sending;
        if (button.firstChild) button.firstChild.textContent = sending ? "Sending... " : "Send Message ";
    }

    function initContactForm() {
        const form = $("#contact-form");
        if (!form || form.dataset.fetch !== "true") return;

        const button = $("#send-btn", form);

        form.addEventListener("submit", async (event) => {
            event.preventDefault();
            clearFormErrors(form);
            setSending(button, true);

            const payload = {
                sender_name: form.elements.sender_name.value.trim(),
                sender_email: form.elements.sender_email.value.trim(),
                subject: form.elements.subject.value.trim(),
                body: form.elements.body.value.trim(),
            };

            try {
                const { response, body } = await fetchJson(form.dataset.api, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(payload),
                });

                if (response.status === 201) {
                    toast(body?.message || "Pesan berhasil dikirim!", "success");
                    form.reset();
                } else if (response.status === 422) {
                    showFieldErrors(form, body?.errors || {});
                    toast("Periksa kembali isian formulirmu.", "error");
                } else if (response.status === 429) {
                    toast("Terlalu banyak percobaan. Coba lagi dalam satu menit.", "error");
                } else {
                    toast("Terjadi kesalahan pada server. Coba lagi nanti.", "error");
                }
            } catch (error) {
                console.error("contact form:", error);
                toast("Tidak dapat terhubung ke server. Periksa koneksi internetmu.", "error");
            } finally {
                setSending(button, false);
            }
        });
    }

    /* ------------------------------------------------------------------
     * 5. API PUBLIK EKSTERNAL: statistik GitHub
     * ------------------------------------------------------------------ */

    async function loadGithubStats() {
        const container = $("#github-stats-container");
        const username = container?.dataset.githubUser;
        if (!container || !username) return;

        const cacheKey = `gh-stats:${username}`;
        let user = null;

        // Cache 10 menit di sessionStorage (API GitHub tanpa token dibatasi 60 request/jam).
        try {
            const cached = JSON.parse(sessionStorage.getItem(cacheKey) || "null");
            if (cached && Date.now() - cached.at < 600000) user = cached.data;
        } catch {
            /* abaikan: storage mungkin diblokir */
        }

        try {
            if (!user) {
                const { response, body } = await fetchJson(`https://api.github.com/users/${encodeURIComponent(username)}`);
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                user = body;
                try {
                    sessionStorage.setItem(cacheKey, JSON.stringify({ at: Date.now(), data: user }));
                } catch {
                    /* abaikan */
                }
            }

            const chip = (label, value) =>
                `<span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs"><strong>${esc(value)}</strong> ${esc(label)}</span>`;

            container.innerHTML = `
                <a href="${esc(safeUrl(user.html_url))}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 text-xs font-medium underline-offset-4 hover:underline">
                   <svg class="ico"><use href="#i-github"/></svg> @${esc(user.login)}
                </a>
                ${chip("repos", user.public_repos)}
                ${chip("followers", user.followers)}
                ${chip("following", user.following)}`;
        } catch (error) {
            // Widget ini pelengkap: gagal memuat tidak boleh mengganggu halaman.
            console.warn("loadGithubStats:", error);
            container.innerHTML = "";
        }
    }

    /* ------------------------------------------------------------------
     * Inisialisasi
     * ------------------------------------------------------------------ */

    function init() {
        $("#search-project")?.addEventListener("input", debounce(filterProjects, 300));
        initContactForm();

        loadSkills();
        loadProjects();
        loadExperiences();
        loadCertificates();
        loadGithubStats();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
