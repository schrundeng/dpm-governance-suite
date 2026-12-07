import "./index.css";
import {
  createIcons,
  ShieldCheck,
  ArrowRight,
  ArrowLeft,
  Loader2,
  Inbox,
  UserCheck,
  Download,
  ExternalLink,
  LogOut,
  Layers,
  Clock,
  RefreshCw,
  CheckCircle2,
  BarChart3,
  Building2,
  Search,
  RotateCcw,
  Eye,
  Trash2,
  X,
  ChevronLeft,
  ChevronRight
} from "lucide";

const icons = {
  ShieldCheck,
  ArrowRight,
  ArrowLeft,
  Loader2,
  Inbox,
  UserCheck,
  Download,
  ExternalLink,
  LogOut,
  Layers,
  Clock,
  RefreshCw,
  CheckCircle2,
  BarChart3,
  Building2,
  Search,
  RotateCcw,
  Eye,
  Trash2,
  X,
  ChevronLeft,
  ChevronRight
};

function refreshIcons() {
  createIcons({ icons });
}

function escapeHtml(str) {
  return String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function formatDate(isoStr) {
  if (!isoStr) return "-";
  const d = new Date(isoStr);
  if (Number.isNaN(d.getTime())) return isoStr;
  return d.toLocaleString("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit"
  });
}

const STATUS_META = {
  pending: {
    label: "Pending",
    badgeClass: "border border-amber-500/30 bg-amber-500/15 text-amber-300"
  },
  diproses: {
    label: "Diproses",
    badgeClass: "border border-sky-500/30 bg-sky-500/15 text-sky-300"
  },
  selesai: {
    label: "Selesai",
    badgeClass: "border border-emerald-500/30 bg-emerald-500/15 text-emerald-300"
  }
};

const state = {
  page: 1,
  limit: 10,
  search: "",
  status: "",
  kategori: "",
  fakultas: "",
  sort: "terbaru",
  items: [],
  activeTicket: null
};

function showToast(message, type = "success") {
  const container = document.getElementById("toast-container");
  if (!container) return;

  const tone =
    type === "error"
      ? "border-rose-500/40 bg-rose-950/90 text-rose-200"
      : "border-emerald-500/40 bg-emerald-950/90 text-emerald-200";

  const el = document.createElement("div");
  el.className = `rounded-xl border px-4 py-3 text-xs font-medium shadow-xl backdrop-blur-md transition-opacity duration-300 ${tone}`;
  el.textContent = message;
  container.appendChild(el);

  setTimeout(() => {
    el.classList.add("opacity-0");
    setTimeout(() => el.remove(), 300);
  }, 3000);
}

async function apiFetch(url, options = {}) {
  const res = await fetch(url, {
    credentials: "include",
    headers: {
      "Content-Type": "application/json",
      ...(options.headers || {})
    },
    ...options
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    const err = new Error(data.detail || `Request failed (${res.status})`);
    err.status = res.status;
    throw err;
  }
  return data;
}

function setView(viewName, username = "") {
  const loading = document.getElementById("auth-loading");
  const login = document.getElementById("login-view");
  const dashboard = document.getElementById("dashboard-view");

  loading.classList.add("hidden");
  login.classList.add("hidden");
  login.classList.remove("flex");
  dashboard.classList.add("hidden");
  dashboard.classList.remove("flex");

  if (viewName === "login") {
    login.classList.remove("hidden");
    login.classList.add("flex");
  } else if (viewName === "dashboard") {
    document.getElementById("admin-username").textContent = username || "admin";
    dashboard.classList.remove("hidden");
    dashboard.classList.add("flex");
  } else {
    loading.classList.remove("hidden");
  }
  refreshIcons();
}

function renderAnalytics(data) {
  const summary = data.summary || {};
  document.getElementById("stat-total").textContent = summary.total ?? 0;
  document.getElementById("stat-pending").textContent = summary.pending ?? 0;
  document.getElementById("stat-diproses").textContent = summary.diproses ?? 0;
  document.getElementById("stat-selesai").textContent = summary.selesai ?? 0;

  const total = Math.max(1, summary.total || 0);

  // Kategori breakdown
  const katEl = document.getElementById("analytics-kategori");
  const categories = data.by_kategori || [];
  if (categories.length === 0) {
    katEl.innerHTML = '<div class="text-xs text-slate-500">Belum ada data kategori.</div>';
  } else {
    katEl.innerHTML = categories
      .map((item) => {
        const pct = Math.round((item.total / total) * 100);
        const pPct = item.total ? (item.pending / item.total) * 100 : 0;
        const dPct = item.total ? (item.diproses / item.total) * 100 : 0;
        const sPct = item.total ? (item.selesai / item.total) * 100 : 0;
        const isActive = state.kategori === item.kategori;

        return `
          <button type="button" data-filter-kategori="${escapeHtml(item.kategori)}"
            class="w-full rounded-xl border p-2.5 text-left transition ${
              isActive
                ? "border-amber-400/60 bg-amber-500/10"
                : "border-white/5 bg-white/[0.02] hover:border-white/15 hover:bg-white/[0.04]"
            }">
            <div class="mb-1.5 flex items-center justify-between text-xs">
              <span class="font-medium text-slate-200">${escapeHtml(item.kategori)}</span>
              <span class="text-slate-400">
                <strong class="text-white">${item.total}</strong> (${pct}%)
                <span class="ml-2 text-[11px] text-amber-300">${item.pending}P</span>
                <span class="text-[11px] text-sky-300">${item.diproses}D</span>
                <span class="text-[11px] text-emerald-300">${item.selesai}S</span>
              </span>
            </div>
            <div class="flex h-2 w-full overflow-hidden rounded-full bg-white/5">
              <div style="width:${pPct}%" class="bg-amber-400/80" title="Pending: ${item.pending}"></div>
              <div style="width:${dPct}%" class="bg-sky-400/80" title="Diproses: ${item.diproses}"></div>
              <div style="width:${sPct}%" class="bg-emerald-400/80" title="Selesai: ${item.selesai}"></div>
            </div>
          </button>
        `;
      })
      .join("");
  }

  // Fakultas breakdown + populate select options
  const fakEl = document.getElementById("analytics-fakultas");
  const fakSelect = document.getElementById("filter-fakultas");
  const faculties = data.by_fakultas || [];

  const currentFak = state.fakultas;
  fakSelect.innerHTML =
    '<option value="">Semua Fakultas</option>' +
    faculties
      .map(
        (f) =>
          `<option value="${escapeHtml(f.fakultas)}" ${
            currentFak === f.fakultas ? "selected" : ""
          }>${escapeHtml(f.fakultas)} (${f.total})</option>`
      )
      .join("");

  if (faculties.length === 0) {
    fakEl.innerHTML = '<div class="text-xs text-slate-500">Belum ada data fakultas.</div>';
  } else {
    const maxFak = Math.max(1, faculties[0]?.total || 1);
    fakEl.innerHTML = faculties
      .map((item) => {
        const widthPct = Math.round((item.total / maxFak) * 100);
        const isActive = state.fakultas === item.fakultas;
        return `
          <button type="button" data-filter-fakultas="${escapeHtml(item.fakultas)}"
            class="w-full rounded-xl border p-2.5 text-left transition ${
              isActive
                ? "border-amber-400/60 bg-amber-500/10"
                : "border-white/5 bg-white/[0.02] hover:border-white/15 hover:bg-white/[0.04]"
            }">
            <div class="mb-1 flex items-center justify-between gap-2 text-xs">
              <span class="truncate font-medium text-slate-200">${escapeHtml(item.fakultas)}</span>
              <span class="shrink-0 font-semibold text-amber-300">${item.total}</span>
            </div>
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-white/5">
              <div style="width:${widthPct}%" class="h-full rounded-full bg-gradient-to-r from-amber-500 to-amber-300"></div>
            </div>
          </button>
        `;
      })
      .join("");
  }
}

function renderTickets(data) {
  state.items = data.items || [];
  const tbody = document.getElementById("tickets-tbody");

  if (state.items.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-400">
          Tidak ada ticket aspirasi yang sesuai dengan filter saat ini.
        </td>
      </tr>
    `;
  } else {
    const startNo = (data.page - 1) * data.limit;
    tbody.innerHTML = state.items
      .map((item, idx) => {
        const meta = STATUS_META[item.status] || STATUS_META.pending;
        return `
          <tr class="transition hover:bg-white/[0.02]">
            <td class="px-4 py-3.5 align-top text-xs text-slate-500">${startNo + idx + 1}</td>
            <td class="px-4 py-3.5 align-top">
              <div class="font-medium text-white">${escapeHtml(item.nama)}</div>
              <div class="mt-0.5 text-xs text-slate-400">NIM: ${escapeHtml(item.nim)}</div>
            </td>
            <td class="px-4 py-3.5 align-top text-xs text-slate-300">${escapeHtml(item.fakultas)}</td>
            <td class="px-4 py-3.5 align-top">
              <span class="inline-block rounded-full border border-white/10 bg-white/[0.05] px-2.5 py-0.5 text-xs font-medium text-slate-200">
                ${escapeHtml(item.kategori)}
              </span>
            </td>
            <td class="px-4 py-3.5 align-top">
              <div class="font-medium text-white line-clamp-1">${escapeHtml(item.judul)}</div>
              <div class="mt-1 text-xs text-slate-400 line-clamp-2">${escapeHtml(item.isi)}</div>
            </td>
            <td class="px-4 py-3.5 align-top">
              <select data-status-id="${escapeHtml(item.id)}"
                class="rounded-lg px-2.5 py-1 text-xs font-medium outline-none cursor-pointer bg-[#0D1526] ${meta.badgeClass}">
                <option value="pending" ${item.status === "pending" ? "selected" : ""}>Pending</option>
                <option value="diproses" ${item.status === "diproses" ? "selected" : ""}>Diproses</option>
                <option value="selesai" ${item.status === "selesai" ? "selected" : ""}>Selesai</option>
              </select>
            </td>
            <td class="px-4 py-3.5 align-top text-xs text-slate-400">${escapeHtml(formatDate(item.created_at))}</td>
            <td class="px-4 py-3.5 align-top text-right">
              <div class="inline-flex items-center gap-1.5">
                <button type="button" data-detail-id="${escapeHtml(item.id)}" title="Lihat Detail"
                  class="rounded-lg border border-white/10 bg-white/[0.04] p-1.5 text-slate-300 transition hover:bg-white/[0.1] hover:text-white">
                  <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                </button>
                <button type="button" data-delete-id="${escapeHtml(item.id)}" title="Hapus Ticket"
                  class="rounded-lg border border-rose-500/20 bg-rose-500/10 p-1.5 text-rose-300 transition hover:bg-rose-500/20">
                  <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                </button>
              </div>
            </td>
          </tr>
        `;
      })
      .join("");
  }

  // Pagination info & buttons
  const infoEl = document.getElementById("pagination-info");
  const btnsEl = document.getElementById("pagination-buttons");
  if (data.total === 0) {
    infoEl.textContent = "Menampilkan 0 data";
    btnsEl.innerHTML = "";
  } else {
    const start = (data.page - 1) * data.limit + 1;
    const end = Math.min(data.page * data.limit, data.total);
    infoEl.textContent = `Menampilkan ${start}-${end} dari ${data.total} ticket`;

    let html = `
      <button type="button" data-page="${data.page - 1}" ${data.page <= 1 ? "disabled" : ""}
        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-white/10 bg-white/[0.04] text-slate-300 disabled:opacity-40">
        <i data-lucide="chevron-left" class="h-4 w-4"></i>
      </button>
    `;
    for (let p = 1; p <= data.total_pages; p++) {
      const active = p === data.page;
      html += `
        <button type="button" data-page="${p}"
          class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg border px-2 text-xs font-medium transition ${
            active
              ? "border-amber-400 bg-amber-400 text-black"
              : "border-white/10 bg-white/[0.04] text-slate-300 hover:bg-white/[0.08]"
          }">
          ${p}
        </button>
      `;
    }
    html += `
      <button type="button" data-page="${data.page + 1}" ${data.page >= data.total_pages ? "disabled" : ""}
        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-white/10 bg-white/[0.04] text-slate-300 disabled:opacity-40">
        <i data-lucide="chevron-right" class="h-4 w-4"></i>
      </button>
    `;
    btnsEl.innerHTML = html;
  }

  refreshIcons();
}

function buildFilterParams() {
  const params = new URLSearchParams();
  params.set("page", String(state.page));
  params.set("limit", String(state.limit));
  params.set("sort", state.sort);
  if (state.search) params.set("search", state.search);
  if (state.status) params.set("status", state.status);
  if (state.kategori) params.set("kategori", state.kategori);
  if (state.fakultas) params.set("fakultas", state.fakultas);
  return params;
}

async function loadDashboardData() {
  try {
    const [analytics, tickets] = await Promise.all([
      apiFetch("/api/admin/aspirasi/analytics"),
      apiFetch(`/api/admin/aspirasi?${buildFilterParams().toString()}`)
    ]);
    renderAnalytics(analytics);
    renderTickets(tickets);
  } catch (err) {
    if (err.status === 401) {
      setView("login");
      return;
    }
    showToast(err.message || "Gagal memuat data dashboard", "error");
  }
}

async function updateTicketStatus(id, status) {
  try {
    await apiFetch("/api/admin/aspirasi/status", {
      method: "PUT",
      body: JSON.stringify({ id, status })
    });
    showToast(`Status ticket diperbarui menjadi "${status}"`);
    await loadDashboardData();
    if (state.activeTicket && state.activeTicket.id === id) {
      state.activeTicket.status = status;
      openDetailModal(state.activeTicket);
    }
  } catch (err) {
    showToast(err.message || "Gagal memperbarui status", "error");
  }
}

async function deleteTicket(id) {
  if (!window.confirm("Yakin ingin menghapus ticket aspirasi ini secara permanen?")) {
    return;
  }
  try {
    await apiFetch(`/api/admin/aspirasi?id=${encodeURIComponent(id)}`, {
      method: "DELETE"
    });
    showToast("Ticket berhasil dihapus");
    closeDetailModal();
    await loadDashboardData();
  } catch (err) {
    showToast(err.message || "Gagal menghapus ticket", "error");
  }
}

function openDetailModal(ticket) {
  state.activeTicket = ticket;
  const modal = document.getElementById("detail-modal");
  const meta = STATUS_META[ticket.status] || STATUS_META.pending;

  document.getElementById("modal-kategori").textContent = ticket.kategori;
  const badge = document.getElementById("modal-status-badge");
  badge.textContent = meta.label;
  badge.className = `rounded-full px-3 py-1 text-xs font-medium ${meta.badgeClass}`;

  document.getElementById("modal-judul").textContent = ticket.judul;
  document.getElementById("modal-nama").textContent = ticket.nama;
  document.getElementById("modal-nim").textContent = ticket.nim;
  document.getElementById("modal-fakultas").textContent = ticket.fakultas;
  document.getElementById("modal-waktu").textContent = formatDate(ticket.created_at);
  document.getElementById("modal-isi").textContent = ticket.isi;
  document.getElementById("modal-status-select").value = ticket.status;

  modal.classList.remove("hidden");
  modal.classList.add("flex");
  refreshIcons();
}

function closeDetailModal() {
  state.activeTicket = null;
  const modal = document.getElementById("detail-modal");
  modal.classList.add("hidden");
  modal.classList.remove("flex");
}

function syncFilterInputs() {
  document.getElementById("filter-search").value = state.search;
  document.getElementById("filter-status").value = state.status;
  document.getElementById("filter-kategori").value = state.kategori;
  document.getElementById("filter-fakultas").value = state.fakultas;
  document.getElementById("filter-sort").value = state.sort;
}

function bindEvents() {
  // Login form
  document.getElementById("login-form").addEventListener("submit", async (e) => {
    e.preventDefault();
    const errBox = document.getElementById("login-error");
    const submitBtn = document.getElementById("login-submit");
    errBox.classList.add("hidden");
    submitBtn.disabled = true;

    try {
      const username = document.getElementById("login-username").value.trim();
      const password = document.getElementById("login-password").value.trim();
      const res = await apiFetch("/api/auth/login", {
        method: "POST",
        body: JSON.stringify({ username, password })
      });
      setView("dashboard", res.username);
      await loadDashboardData();
    } catch (err) {
      errBox.textContent = err.message || "Login gagal.";
      errBox.classList.remove("hidden");
    } finally {
      submitBtn.disabled = false;
    }
  });

  // Logout
  document.getElementById("logout-btn").addEventListener("click", async () => {
    if (!window.confirm("Apakah Anda yakin ingin logout?")) return;
    await apiFetch("/api/auth/logout", { method: "POST" }).catch(() => {});
    setView("login");
  });

  // Export CSV
  document.getElementById("export-csv-btn").addEventListener("click", () => {
    const params = buildFilterParams();
    params.delete("page");
    params.delete("limit");
    window.location.href = `/api/admin/aspirasi/export?${params.toString()}`;
  });

  // Search (debounced)
  let searchTimer = null;
  document.getElementById("filter-search").addEventListener("input", (e) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      state.search = e.target.value.trim();
      state.page = 1;
      loadDashboardData();
    }, 300);
  });

  // Dropdown filters
  ["status", "kategori", "fakultas", "sort"].forEach((key) => {
    document.getElementById(`filter-${key}`).addEventListener("change", (e) => {
      state[key] = e.target.value;
      state.page = 1;
      loadDashboardData();
    });
  });

  // Page size
  document.getElementById("page-size").addEventListener("change", (e) => {
    state.limit = parseInt(e.target.value, 10) || 10;
    state.page = 1;
    loadDashboardData();
  });

  // Reset filters
  document.getElementById("filter-reset").addEventListener("click", () => {
    state.search = "";
    state.status = "";
    state.kategori = "";
    state.fakultas = "";
    state.sort = "terbaru";
    state.page = 1;
    syncFilterInputs();
    loadDashboardData();
  });

  // Analytics quick-filter clicks
  document.getElementById("analytics-kategori").addEventListener("click", (e) => {
    const btn = e.target.closest("[data-filter-kategori]");
    if (!btn) return;
    const val = btn.getAttribute("data-filter-kategori");
    state.kategori = state.kategori === val ? "" : val;
    state.page = 1;
    syncFilterInputs();
    loadDashboardData();
  });

  document.getElementById("analytics-fakultas").addEventListener("click", (e) => {
    const btn = e.target.closest("[data-filter-fakultas]");
    if (!btn) return;
    const val = btn.getAttribute("data-filter-fakultas");
    state.fakultas = state.fakultas === val ? "" : val;
    state.page = 1;
    syncFilterInputs();
    loadDashboardData();
  });

  // Table actions (delegated)
  const tbody = document.getElementById("tickets-tbody");
  tbody.addEventListener("change", (e) => {
    const select = e.target.closest("[data-status-id]");
    if (!select) return;
    updateTicketStatus(select.getAttribute("data-status-id"), select.value);
  });

  tbody.addEventListener("click", (e) => {
    const detailBtn = e.target.closest("[data-detail-id]");
    if (detailBtn) {
      const id = detailBtn.getAttribute("data-detail-id");
      const ticket = state.items.find((t) => t.id === id);
      if (ticket) openDetailModal(ticket);
      return;
    }

    const deleteBtn = e.target.closest("[data-delete-id]");
    if (deleteBtn) {
      deleteTicket(deleteBtn.getAttribute("data-delete-id"));
    }
  });

  // Pagination clicks
  document.getElementById("pagination-buttons").addEventListener("click", (e) => {
    const btn = e.target.closest("[data-page]");
    if (!btn || btn.disabled) return;
    state.page = parseInt(btn.getAttribute("data-page"), 10) || 1;
    loadDashboardData();
  });

  // Modal controls
  document.getElementById("modal-close").addEventListener("click", closeDetailModal);
  document.getElementById("detail-modal").addEventListener("click", (e) => {
    if (e.target.id === "detail-modal") closeDetailModal();
  });
  document.getElementById("modal-status-select").addEventListener("change", (e) => {
    if (state.activeTicket) {
      updateTicketStatus(state.activeTicket.id, e.target.value);
    }
  });
  document.getElementById("modal-delete-btn").addEventListener("click", () => {
    if (state.activeTicket) {
      deleteTicket(state.activeTicket.id);
    }
  });
}

async function init() {
  refreshIcons();
  bindEvents();
  try {
    const me = await apiFetch("/api/auth/me");
    setView("dashboard", me.username);
    await loadDashboardData();
  } catch {
    setView("login");
  }
}

document.addEventListener("DOMContentLoaded", init);
