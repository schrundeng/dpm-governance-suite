<?php
$currentQuery = http_build_query(array_filter([
    'search' => $search ?? '',
    'status' => $statusFilter ?? '',
    'kategori' => $kategoriFilter ?? '',
    'fakultas' => $fakultasFilter ?? '',
    'date_from' => $dateFrom ?? '',
    'date_to' => $dateTo ?? '',
], fn($v) => $v !== ''));

$flashMessage = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

$buildFilterUrl = function ($overrides = []) use ($search, $statusFilter, $kategoriFilter, $fakultasFilter, $dateFrom, $dateTo) {
    $params = array_merge([
        'search' => $search ?? '',
        'status' => $statusFilter ?? '',
        'kategori' => $kategoriFilter ?? '',
        'fakultas' => $fakultasFilter ?? '',
        'date_from' => $dateFrom ?? '',
        'date_to' => $dateTo ?? '',
    ], $overrides);
    $params = array_filter($params, fn($v) => $v !== '');
    return '/admin/dashboard' . ($params ? '?' . http_build_query($params) : '');
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — DPM UB 2026</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap');

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f3f4f6; min-height: 100vh; color: #1f2937; }

        /* Navbar (matches original mobile-responsive portal & Baleg styling) */
        .navbar {
            background: #1e3a5f;
            color: #fff;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .navbar h1 {
            font-size: 1.15rem;
            font-weight: 700;
            color: #fbbf24;
            display: flex;
            align-items: center;
        }
        .brand-short {
            display: none;
        }
        .navbar-right {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            font-size: 0.875rem;
        }
        .user-greeting {
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.9rem;
        }
        .user-greeting b {
            color: #ffffff;
        }
        .nav-portal {
            color: #e2e8f0;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.875rem;
            padding: 0.35rem 0.75rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            transition: all 0.15s ease;
        }
        .nav-portal:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
            text-decoration: none;
        }
        .portal-text-short {
            display: none;
        }
        .btn-logout {
            padding: 0.4rem 1rem;
            background: #fee2e2;
            color: #b91c1c !important;
            border-radius: 6px;
            font-weight: 600 !important;
            font-size: 0.85rem;
            text-decoration: none !important;
            transition: background 0.15s;
        }
        .btn-logout:hover {
            background: #fca5a5;
        }

        .container { max-width: 100%; margin: 2rem auto; padding: 0 2rem; }

        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 0.75rem; }
        .top-bar h2 { font-size: 1.2rem; color: #1f2937; font-weight: 700; }
        .top-actions { display: flex; gap: 0.6rem; align-items: center; }
        .btn-export {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.45rem 0.9rem;
            background: #059669;
            color: #fff;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .btn-export:hover { background: #047857; }
        .btn-export:focus-visible,
        .stat-card:focus-visible,
        .breakdown-item:focus-visible,
        .btn-icon:focus-visible,
        .pagination-btn:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
        }

        .flash-banner {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            margin-bottom: 1.25rem;
            font-size: 0.875rem;
            font-weight: 500;
        }

        /* Status KPI Cards */
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem; }
        .stat-card {
            background: #fff;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            text-decoration: none;
            color: inherit;
            border: 1px solid transparent;
            transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
            display: block;
        }
        .stat-card:hover { border-color: #cbd5e1; transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08); }
        .stat-card.active { border-color: #1e3a5f; background: #f8fafc; }
        .stat-card .num { font-size: 1.8rem; font-weight: 700; color: #1e3a5f; }
        .stat-card .label { font-size: 0.8rem; color: #6b7280; margin-top: 2px; font-weight: 500; }

        /* Analytics Breakdown */
        .analytics-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem; }
        .panel { background: #fff; border-radius: 8px; padding: 1.15rem 1.25rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); }
        .panel-header { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 0.85rem; }
        .panel-header h3 { font-size: 0.95rem; font-weight: 700; color: #1f2937; }
        .panel-header span { font-size: 0.75rem; color: #6b7280; }
        .breakdown-list { display: flex; flex-direction: column; gap: 0.55rem; max-height: 240px; overflow-y: auto; padding-right: 2px; }
        .breakdown-item {
            display: block;
            text-decoration: none;
            color: inherit;
            padding: 0.5rem 0.7rem;
            border-radius: 6px;
            border: 1px solid #f1f5f9;
            background: #f9fafb;
            transition: border-color 0.15s ease, background 0.15s ease;
        }
        .breakdown-item:hover { border-color: #cbd5e1; background: #f1f5f9; }
        .breakdown-item.active { border-color: #1e3a5f; background: #eff6ff; }
        .breakdown-top { display: flex; justify-content: space-between; align-items: center; font-size: 0.825rem; margin-bottom: 0.35rem; gap: 0.5rem; }
        .breakdown-name { font-weight: 600; color: #1f2937; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .breakdown-meta { font-size: 0.75rem; color: #4b5563; white-space: nowrap; }
        .bar-track { height: 7px; width: 100%; background: #e5e7eb; border-radius: 999px; overflow: hidden; display: flex; }
        .bar-pending { background: #f59e0b; height: 100%; }
        .bar-diproses { background: #0284c7; height: 100%; }
        .bar-selesai { background: #059669; height: 100%; }
        .bar-fakultas { background: #1e3a5f; height: 100%; }

        /* Filter Panel */
        .filters {
            background: #fff;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            gap: 0.75rem 1rem;
            flex-wrap: wrap;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            align-items: center;
        }
        .filter-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.65rem 0.85rem;
        }
        .filter-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
            margin-left: auto;
        }
        .filters select, .filters input {
            padding: 0.4rem 0.7rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.85rem;
            background: #fff;
            color: #374151;
            font-family: inherit;
        }
        .filters label {
            font-size: 0.825rem;
            color: #374151;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-weight: 500;
        }
        .filters button {
            padding: 0.42rem 0.85rem;
            background: #1e3a5f;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            transition: background 0.15s ease;
        }
        .filters button:hover { background: #1e40af; }
        .filters a.reset-link {
            padding: 0.4rem 0.65rem;
            font-size: 0.85rem;
            color: #6b7280;
            text-decoration: none;
            border-radius: 6px;
        }
        .filters a.reset-link:hover { text-decoration: underline; color: #1f2937; }

        /* Table Card */
        .card { background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); overflow: hidden; margin-bottom: 2rem; }
        .table-scroll { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 980px; }
        th { background: #f9fafb; padding: 0.75rem 1rem; text-align: left; font-size: 0.8rem; color: #6b7280; text-transform: uppercase; border-bottom: 1px solid #e5e7eb; }
        td { padding: 0.875rem 1rem; font-size: 0.875rem; color: #374151; border-bottom: 1px solid #f3f4f6; vertical-align: middle; word-break: break-word; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f9fafb; }

        .empty { text-align: center; padding: 3rem; color: #9ca3af; }
        .student-info { display: flex; flex-direction: column; gap: 0.2rem; }
        .student-name { font-weight: 600; color: #111827; }
        .student-nim { color: #4b5563; font-size: 0.8rem; }

        .category-badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 600; background: #f3f4f6; color: #4b5563; border: 1px solid #e5e7eb; }
        .aspiration-title { font-weight: 600; color: #1f2937; margin-bottom: 0.25rem; }
        .aspiration-text {
            color: #4b5563;
            font-size: 0.85rem;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .status-select {
            padding: 0.3rem 0.55rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid;
            font-family: inherit;
        }
        .status-pending { background: #fef3c7; color: #92400e; border-color: #fcd34d; }
        .status-diproses { background: #e0f2fe; color: #075985; border-color: #7dd3fc; }
        .status-selesai { background: #d1fae5; color: #065f46; border-color: #6ee7b7; }
        .status-pill {
            display: inline-block;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            border: 1px solid transparent;
        }

        /* Icon Action Buttons + Tooltips (matching WebDPM Budget admin style) */
        .action-group { display: flex; gap: 0.4rem; align-items: center; }
        .action-group form { margin: 0; display: inline-flex; }
        .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .btn-detail-icon {
            background: #f3f4f6;
            color: #4b5563;
            border-color: #e5e7eb;
        }
        .btn-detail-icon:hover {
            background: #e5e7eb;
            color: #1f2937;
        }
        .btn-delete-icon {
            background: #fee2e2;
            color: #dc2626;
            border-color: #fecaca;
        }
        .btn-delete-icon:hover {
            background: #fecaca;
            color: #991b1b;
        }

        [data-tooltip] {
            position: relative;
        }
        [data-tooltip]::before {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 125%;
            left: 50%;
            transform: translateX(-50%);
            background-color: #1f2937;
            color: #fff;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s, visibility 0.2s;
            z-index: 100;
            pointer-events: none;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        [data-tooltip]::after {
            content: "";
            position: absolute;
            bottom: 115%;
            left: 50%;
            transform: translateX(-50%);
            border-width: 5px;
            border-style: solid;
            border-color: #1f2937 transparent transparent transparent;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s, visibility 0.2s;
            z-index: 100;
            pointer-events: none;
        }
        .btn-delete-icon[data-tooltip]::before {
            left: auto;
            right: 0;
            transform: none;
        }
        [data-tooltip]:hover::before,
        [data-tooltip]:hover::after,
        [data-tooltip]:focus-visible::before,
        [data-tooltip]:focus-visible::after {
            opacity: 1;
            visibility: visible;
        }

        /* Pagination Styling matching WebDPM */
        .pagination-container { display: flex; justify-content: space-between; align-items: center; padding: 1rem; background: #fff; border-top: 1px solid #e5e7eb; }
        .pagination-left { display: flex; align-items: center; gap: 1rem; }
        .pagination-info { font-size: 0.875rem; color: #6b7280; }
        .pagination-size { font-size: 0.875rem; color: #4b5563; }
        .pagination-size select { padding: 0.25rem 0.5rem; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.875rem; margin-left: 0.25rem; background: #fff; color: #374151; }
        .pagination-buttons { display: flex; align-items: center; gap: 0.25rem; }
        .pagination-btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.35rem 0.75rem; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; color: #374151; font-size: 0.875rem; cursor: pointer; height: 32px; min-width: 32px; transition: all 0.2s ease; }
        .pagination-btn:hover { background: #f9fafb; }
        .pagination-btn.active { background: #1e3a5f; color: #fff; border-color: #1e3a5f; }
        .pagination-btn.disabled { background: #f3f4f6; color: #9ca3af; cursor: not-allowed; border-color: #e5e7eb; }

        /* Native Modal Dialog */
        dialog.detail-dialog {
            margin: auto;
            border: none;
            border-radius: 10px;
            max-width: 640px;
            width: calc(100% - 2rem);
            padding: 1.5rem;
            background: #fff;
            color: #1f2937;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);
        }
        dialog.detail-dialog:modal {
            overscroll-behavior: contain;
        }
        dialog.detail-dialog::backdrop {
            background: rgba(15, 23, 42, 0.6);
            overflow: hidden;
            overscroll-behavior: contain;
        }
        .dialog-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
        }
        .dialog-badges {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            flex-wrap: wrap;
        }
        .modal-close {
            border: none;
            background: #f3f4f6;
            width: 32px;
            height: 32px;
            border-radius: 999px;
            cursor: pointer;
            color: #4b5563;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: background 0.15s ease;
        }
        .modal-close:hover { background: #e5e7eb; color: #111827; }
        .dialog-title {
            margin-top: 0.75rem;
            font-size: 1.1rem;
            font-weight: 700;
            color: #111827;
            line-height: 1.35;
        }
        .modal-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem 1rem;
            font-size: 0.82rem;
            color: #6b7280;
            margin: 0.65rem 0 1rem;
        }
        .modal-body {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1rem;
            font-size: 0.88rem;
            line-height: 1.55;
            color: #1f2937;
            white-space: pre-wrap;
            max-height: 320px;
            overflow-y: auto;
        }

        @media (max-width: 960px) {
            .stats { grid-template-columns: repeat(2, 1fr); }
            .analytics-grid { grid-template-columns: 1fr; }
            .filter-actions { margin-left: 0; width: 100%; }
            .filter-actions input { flex: 1; }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 0.75rem 1rem;
                flex-direction: row;
                flex-wrap: nowrap;
                gap: 0.5rem;
                align-items: center;
                text-align: left;
            }
            .navbar h1 {
                font-size: 0.95rem;
                white-space: nowrap;
                flex-shrink: 0;
            }
            .navbar-right {
                gap: 0.6rem;
                flex-shrink: 0;
                align-items: center;
            }
            .user-greeting {
                display: none;
            }
            .portal-text-full {
                display: none;
            }
            .portal-text-short {
                display: inline;
                font-size: 0.825rem;
            }
            .nav-portal {
                padding: 0.3rem 0.65rem;
            }
            .btn-logout {
                padding: 0.3rem 0.7rem;
                font-size: 0.775rem !important;
            }
            .container {
                margin: 1rem auto;
                padding: 0 0.75rem;
            }
            .top-bar {
                margin-bottom: 1rem;
            }
            .top-bar h2 {
                font-size: 1.15rem;
            }
            .stats {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 0.5rem;
            }
            .stat-card {
                min-width: unset;
                padding: 0.75rem;
            }
            .stat-card .num {
                font-size: 1.3rem;
            }
            .stat-card .label {
                font-size: 0.75rem;
            }
            .filters {
                flex-direction: column;
                align-items: stretch;
                gap: 0.5rem;
                padding: 0.75rem;
            }
            .filter-group, .filter-actions {
                flex-direction: column;
                align-items: stretch;
                gap: 0.5rem;
                width: 100%;
                margin-left: 0;
            }
            .filters label {
                display: grid;
                grid-template-columns: 78px minmax(0, 1fr);
                align-items: center;
                gap: 0.65rem;
                width: 100%;
            }
            .filters select, .filters input {
                width: 100%;
                max-width: none !important;
                height: 38px;
                padding: 0 0.75rem;
                text-align: left;
                margin-left: 0 !important;
            }
            .filters button {
                width: 100%;
                height: 38px;
                text-align: center;
                margin-left: 0 !important;
            }
            .filters a.reset-link {
                width: 100%;
                text-align: center;
                margin-left: 0 !important;
            }
            .pagination-container {
                flex-direction: column;
                gap: 1rem;
                align-items: center;
                text-align: center;
            }
            .pagination-left {
                flex-direction: column;
                gap: 0.5rem;
            }
            .pagination-buttons {
                justify-content: center;
                width: 100%;
                flex-wrap: wrap;
            }
        }

        @media (max-width: 420px) {
            .navbar {
                padding: 0.65rem 0.75rem;
            }
            .navbar h1 {
                font-size: 0.875rem;
            }
            .brand-full {
                display: none;
            }
            .brand-short {
                display: inline;
            }
            .navbar-right {
                gap: 0.45rem;
            }
            .nav-portal {
                padding: 0.25rem 0.5rem;
            }
            .portal-text-short {
                font-size: 0.8rem;
            }
            .btn-logout {
                padding: 0.25rem 0.55rem;
                font-size: 0.75rem !important;
            }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <h1>
        <span class="brand-full">DPM UB 2026 — Admin Portal</span>
        <span class="brand-short">DPM Admin</span>
    </h1>
    <div class="navbar-right">
        <span class="user-greeting">Halo, <b><?= htmlspecialchars($_SESSION['admin_user']) ?></b></span>
        <a href="http://localhost:3000" target="_blank" class="nav-portal">
            <span class="portal-text-full">Lihat Portal</span>
            <span class="portal-text-short">Portal</span>
        </a>
        <a href="/admin/logout" class="btn-logout" onclick="return confirm('Apakah Anda yakin ingin logout?')">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="top-bar">
        <h2>Daftar Aspirasi Mahasiswa</h2>
        <div class="top-actions">
            <a href="/admin/aspirasi/export<?= $currentQuery ? '?' . htmlspecialchars($currentQuery) : '' ?>" class="btn-export">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    <?php if ($flashMessage !== ''): ?>
        <div class="flash-banner"><?= htmlspecialchars($flashMessage) ?></div>
    <?php endif; ?>

    <!-- Status KPI Cards -->
    <div class="stats">
        <a href="<?= htmlspecialchars($buildFilterUrl(['status' => ''])) ?>" class="stat-card <?= ($statusFilter ?? '') === '' ? 'active' : '' ?>">
            <div class="num"><?= $totalCount ?></div>
            <div class="label">Total Ticket Masuk</div>
        </a>
        <a href="<?= htmlspecialchars($buildFilterUrl(['status' => 'pending'])) ?>" class="stat-card <?= ($statusFilter ?? '') === 'pending' ? 'active' : '' ?>">
            <div class="num" style="color: #d97706;"><?= $pendingCount ?></div>
            <div class="label">Pending (Menunggu)</div>
        </a>
        <a href="<?= htmlspecialchars($buildFilterUrl(['status' => 'diproses'])) ?>" class="stat-card <?= ($statusFilter ?? '') === 'diproses' ? 'active' : '' ?>">
            <div class="num" style="color: #0284c7;"><?= $diprosesCount ?></div>
            <div class="label">Diproses</div>
        </a>
        <a href="<?= htmlspecialchars($buildFilterUrl(['status' => 'selesai'])) ?>" class="stat-card <?= ($statusFilter ?? '') === 'selesai' ? 'active' : '' ?>">
            <div class="num" style="color: #059669;"><?= $selesaiCount ?></div>
            <div class="label">Selesai</div>
        </a>
    </div>

    <!-- Ticket Classification Panels -->
    <div class="analytics-grid">
        <div class="panel">
            <div class="panel-header">
                <h3>Macam Ticket per Kategori</h3>
                <span>Klik untuk filter</span>
            </div>
            <div class="breakdown-list">
                <?php if (empty($kategoriStats)): ?>
                    <div style="font-size: 0.82rem; color: #9ca3af;">Belum ada data kategori.</div>
                <?php else: ?>
                    <?php $safeTotal = max(1, $totalCount); ?>
                    <?php foreach ($kategoriStats as $kat): ?>
                        <?php
                        $kTotal = (int)$kat['total'];
                        $pPct = $kTotal > 0 ? ((int)$kat['pending'] / $kTotal) * 100 : 0;
                        $dPct = $kTotal > 0 ? ((int)$kat['diproses'] / $kTotal) * 100 : 0;
                        $sPct = $kTotal > 0 ? ((int)$kat['selesai'] / $kTotal) * 100 : 0;
                        $pctAll = round(($kTotal / $safeTotal) * 100);
                        $isActiveKat = ($kategoriFilter ?? '') === $kat['kategori'];
                        $nextKat = $isActiveKat ? '' : $kat['kategori'];
                        ?>
                        <a href="<?= htmlspecialchars($buildFilterUrl(['kategori' => $nextKat])) ?>" class="breakdown-item <?= $isActiveKat ? 'active' : '' ?>">
                            <div class="breakdown-top">
                                <span class="breakdown-name"><?= htmlspecialchars($kat['kategori']) ?></span>
                                <span class="breakdown-meta">
                                    <b><?= $kTotal ?></b> (<?= $pctAll ?>%) ·
                                    <span style="color:#d97706"><?= (int)$kat['pending'] ?>P</span> /
                                    <span style="color:#0284c7"><?= (int)$kat['diproses'] ?>D</span> /
                                    <span style="color:#059669"><?= (int)$kat['selesai'] ?>S</span>
                                </span>
                            </div>
                            <div class="bar-track">
                                <div class="bar-pending" style="width: <?= $pPct ?>%"></div>
                                <div class="bar-diproses" style="width: <?= $dPct ?>%"></div>
                                <div class="bar-selesai" style="width: <?= $sPct ?>%"></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <h3>Asal Fakultas Pengirim</h3>
                <span>Klik untuk filter</span>
            </div>
            <div class="breakdown-list">
                <?php if (empty($fakultasStats)): ?>
                    <div style="font-size: 0.82rem; color: #9ca3af;">Belum ada data fakultas.</div>
                <?php else: ?>
                    <?php $maxFak = max(1, (int)$fakultasStats[0]['total']); ?>
                    <?php foreach ($fakultasStats as $fak): ?>
                        <?php
                        $fTotal = (int)$fak['total'];
                        $fWidth = round(($fTotal / $maxFak) * 100);
                        $isActiveFak = ($fakultasFilter ?? '') === $fak['fakultas'];
                        $nextFak = $isActiveFak ? '' : $fak['fakultas'];
                        ?>
                        <a href="<?= htmlspecialchars($buildFilterUrl(['fakultas' => $nextFak])) ?>" class="breakdown-item <?= $isActiveFak ? 'active' : '' ?>">
                            <div class="breakdown-top">
                                <span class="breakdown-name"><?= htmlspecialchars($fak['fakultas']) ?></span>
                                <span class="breakdown-meta"><b><?= $fTotal ?></b> ticket</span>
                            </div>
                            <div class="bar-track">
                                <div class="bar-fakultas" style="width: <?= $fWidth ?>%"></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Filter & Search -->
    <form method="GET" action="/admin/dashboard" class="filters">
        <div class="filter-group">
            <label>Kategori:
                <select name="kategori" onchange="this.form.submit()">
                    <option value="">Semua</option>
                    <?php foreach (['Akademik', 'Fasilitas', 'Kebijakan', 'Kesejahteraan', 'Lainnya'] as $katOpt): ?>
                        <option value="<?= $katOpt ?>" <?= ($kategoriFilter ?? '') === $katOpt ? 'selected' : '' ?>><?= $katOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Status:
                <select name="status" onchange="this.form.submit()">
                    <option value="">Semua</option>
                    <option value="pending" <?= ($statusFilter ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="diproses" <?= ($statusFilter ?? '') === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                    <option value="selesai" <?= ($statusFilter ?? '') === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                </select>
            </label>

            <label>Fakultas:
                <select name="fakultas" onchange="this.form.submit()" style="max-width: 190px;">
                    <option value="">Semua Fakultas</option>
                    <?php foreach ($fakultasStats as $fak): ?>
                        <option value="<?= htmlspecialchars($fak['fakultas']) ?>" <?= ($fakultasFilter ?? '') === $fak['fakultas'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($fak['fakultas']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Dari:
                <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom ?? '') ?>" onchange="this.form.submit()">
            </label>
            <label>Sampai:
                <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo ?? '') ?>" onchange="this.form.submit()">
            </label>

            <label>Urutkan:
                <select id="sortSelect">
                    <option value="terbaru">Terbaru</option>
                    <option value="terlama">Terlama</option>
                    <option value="nama_asc">Nama (A-Z)</option>
                    <option value="nama_desc">Nama (Z-A)</option>
                    <option value="kategori">Kategori</option>
                    <option value="status">Status</option>
                </select>
            </label>
        </div>

        <div class="filter-actions">
            <input type="text" name="search" id="tableSearch" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Cari Nama, NIM, Judul, Isi..." style="min-width: 210px;">
            <button type="submit">Terapkan</button>
            <a href="/admin/dashboard" class="reset-link">Reset</a>
        </div>
    </form>

    <!-- Table Listing -->
    <div class="card">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th style="width: 4%">No</th>
                        <th style="width: 16%">Mahasiswa</th>
                        <th style="width: 14%">Fakultas</th>
                        <th style="width: 10%">Kategori</th>
                        <th style="width: 26%">Ticket Aspirasi</th>
                        <th style="width: 12%">Status</th>
                        <th style="width: 11%">Waktu</th>
                        <th style="width: 7%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($aspirasiList)): ?>
                    <tr><td colspan="8" class="empty">Tidak ada ticket aspirasi yang sesuai filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($aspirasiList as $index => $aspirasi): ?>
                    <?php
                    $st = $aspirasi['status'] ?? 'pending';
                    $statusClass = $st === 'selesai' ? 'status-selesai' : ($st === 'diproses' ? 'status-diproses' : 'status-pending');
                    ?>
                    <tr data-nama="<?= htmlspecialchars(strtolower($aspirasi['nama'])) ?>"
                        data-kategori="<?= htmlspecialchars(strtolower($aspirasi['kategori'])) ?>"
                        data-status="<?= htmlspecialchars(strtolower($st)) ?>"
                        data-created-at="<?= htmlspecialchars($aspirasi['created_at']) ?>">
                        <td><?= $index + 1 ?></td>
                        <td>
                            <div class="student-info">
                                <span class="student-name"><?= htmlspecialchars($aspirasi['nama']) ?></span>
                                <span class="student-nim">NIM: <?= htmlspecialchars($aspirasi['nim']) ?></span>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($aspirasi['fakultas']) ?></td>
                        <td><span class="category-badge"><?= htmlspecialchars($aspirasi['kategori']) ?></span></td>
                        <td>
                            <div class="aspiration-title"><?= htmlspecialchars($aspirasi['judul']) ?></div>
                            <div class="aspiration-text"><?= htmlspecialchars($aspirasi['isi']) ?></div>
                        </td>
                        <td>
                            <form method="POST" action="/admin/aspirasi/update-status">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                                <input type="hidden" name="id" value="<?= htmlspecialchars($aspirasi['id']) ?>">
                                <input type="hidden" name="redirect_query" value="<?= htmlspecialchars($currentQuery) ?>">
                                <select name="status" aria-label="Status ticket" class="status-select <?= $statusClass ?>" onchange="this.form.submit()">
                                    <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="diproses" <?= $st === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                                    <option value="selesai" <?= $st === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                </select>
                            </form>
                        </td>
                        <td><?= date('d M Y, H:i', strtotime($aspirasi['created_at'])) ?></td>
                        <td>
                            <div class="action-group">
                                <button type="button" class="btn-icon btn-detail-icon btn-detail"
                                    data-tooltip="Lihat Detail"
                                    aria-label="Lihat Detail"
                                    data-judul="<?= htmlspecialchars($aspirasi['judul']) ?>"
                                    data-nama="<?= htmlspecialchars($aspirasi['nama']) ?>"
                                    data-nim="<?= htmlspecialchars($aspirasi['nim']) ?>"
                                    data-fakultas="<?= htmlspecialchars($aspirasi['fakultas']) ?>"
                                    data-kategori="<?= htmlspecialchars($aspirasi['kategori']) ?>"
                                    data-status="<?= htmlspecialchars($st) ?>"
                                    data-waktu="<?= htmlspecialchars(date('d M Y, H:i', strtotime($aspirasi['created_at']))) ?>"
                                    data-isi="<?= htmlspecialchars($aspirasi['isi']) ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                                <form method="POST" action="/admin/aspirasi/delete" onsubmit="return confirm('Yakin ingin menghapus ticket ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($aspirasi['id']) ?>">
                                    <input type="hidden" name="redirect_query" value="<?= htmlspecialchars($currentQuery) ?>">
                                    <button type="submit" class="btn-icon btn-delete-icon" data-tooltip="Hapus Ticket" aria-label="Hapus Ticket">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Native Detail Modal Dialog -->
<dialog class="detail-dialog" id="detailModal" closedby="any" aria-labelledby="mJudul">
    <div class="dialog-header">
        <div class="dialog-badges">
            <span class="category-badge" id="mKategori"></span>
            <span class="status-pill" id="mStatus"></span>
        </div>
        <form method="dialog">
            <button type="submit" class="modal-close" aria-label="Tutup dialog" autofocus>
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </form>
    </div>
    <h1 class="dialog-title" id="mJudul"></h1>
    <div class="modal-meta">
        <span><b id="mNama"></b> (NIM: <span id="mNim"></span>)</span>
        <span id="mFakultas"></span>
        <span id="mWaktu"></span>
    </div>
    <div class="modal-body" id="mIsi"></div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Native detail modal dialog handlers
    const modal = document.getElementById('detailModal');
    const statusLabels = {
        pending: { text: 'PENDING', cls: 'status-pill status-pending' },
        diproses: { text: 'DIPROSES', cls: 'status-pill status-diproses' },
        selesai: { text: 'SELESAI', cls: 'status-pill status-selesai' }
    };

    document.querySelectorAll('.btn-detail').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('mJudul').textContent = btn.dataset.judul || '';
            document.getElementById('mNama').textContent = btn.dataset.nama || '';
            document.getElementById('mNim').textContent = btn.dataset.nim || '';
            document.getElementById('mFakultas').textContent = btn.dataset.fakultas || '';
            document.getElementById('mKategori').textContent = btn.dataset.kategori || '';
            document.getElementById('mWaktu').textContent = btn.dataset.waktu || '';
            document.getElementById('mIsi').textContent = btn.dataset.isi || '';

            const stKey = (btn.dataset.status || 'pending').toLowerCase();
            const stMeta = statusLabels[stKey] || statusLabels.pending;
            const stEl = document.getElementById('mStatus');
            stEl.textContent = stMeta.text;
            stEl.className = stMeta.cls;

            modal.showModal();
        });
    });

    // Fallback light-dismiss for browsers without native closedby="any" support
    if (!('closedBy' in HTMLDialogElement.prototype) && modal) {
        const isOutside = (e, dialog) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let pressedOutside = false;
        modal.addEventListener('pointerdown', (e) => { pressedOutside = isOutside(e, modal); });
        modal.addEventListener('pointerup', (e) => { if (pressedOutside && isOutside(e, modal)) modal.close(); });
    }

    // Table pagination, sorting & instant search
    const table = document.querySelector('table');
    if (!table) return;

    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    if (rows.length === 0 || rows[0].querySelector('.empty')) return;

    let itemsPerPage = 10;
    let currentPage = 1;
    let filteredRows = [...rows];

    const card = table.closest('.card');
    const paginationContainer = document.createElement('div');
    paginationContainer.className = 'pagination-container';
    card.appendChild(paginationContainer);

    const searchInput = document.getElementById('tableSearch');
    const sortSelect = document.getElementById('sortSelect');

    function sortRows() {
        const sortBy = sortSelect.value;
        filteredRows.sort((a, b) => {
            if (sortBy === 'terbaru') return new Date(b.dataset.createdAt) - new Date(a.dataset.createdAt);
            if (sortBy === 'terlama') return new Date(a.dataset.createdAt) - new Date(b.dataset.createdAt);
            if (sortBy === 'nama_asc') return a.dataset.nama.localeCompare(b.dataset.nama);
            if (sortBy === 'nama_desc') return b.dataset.nama.localeCompare(a.dataset.nama);
            if (sortBy === 'kategori') return a.dataset.kategori.localeCompare(b.dataset.kategori);
            if (sortBy === 'status') return a.dataset.status.localeCompare(b.dataset.status);
            return 0;
        });
    }

    function updateTable() {
        sortRows();
        const totalItems = filteredRows.length;
        const totalPages = Math.ceil(totalItems / itemsPerPage) || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        rows.forEach(row => row.style.display = 'none');
        const start = (currentPage - 1) * itemsPerPage;
        const end = start + itemsPerPage;

        filteredRows.slice(start, end).forEach((row, index) => {
            row.style.display = '';
            if (row.cells[0]) row.cells[0].textContent = start + index + 1;
            tbody.appendChild(row);
        });

        renderPagination(totalPages, totalItems, start + 1, Math.min(end, totalItems));
    }

    function renderPagination(totalPages, totalItems, startItem, endItem) {
        paginationContainer.innerHTML = '';
        if (totalItems === 0) {
            paginationContainer.innerHTML = '<span class="pagination-info">Menampilkan 0-0 dari 0 data</span>';
            return;
        }

        const leftDiv = document.createElement('div');
        leftDiv.className = 'pagination-left';

        const info = document.createElement('span');
        info.className = 'pagination-info';
        info.innerHTML = `Menampilkan <b>${startItem}-${endItem}</b> dari <b>${totalItems}</b> data`;
        leftDiv.appendChild(info);

        const sizeDiv = document.createElement('div');
        sizeDiv.className = 'pagination-size';
        sizeDiv.innerHTML = 'Tampilkan: ' +
            `<select id="pageSizeSelect">` +
                `<option value="5" ${itemsPerPage === 5 ? 'selected' : ''}>5</option>` +
                `<option value="10" ${itemsPerPage === 10 ? 'selected' : ''}>10</option>` +
                `<option value="15" ${itemsPerPage === 15 ? 'selected' : ''}>15</option>` +
                `<option value="20" ${itemsPerPage === 20 ? 'selected' : ''}>20</option>` +
            `</select> data`;
        leftDiv.appendChild(sizeDiv);
        paginationContainer.appendChild(leftDiv);

        const buttonsDiv = document.createElement('div');
        buttonsDiv.className = 'pagination-buttons';

        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = `pagination-btn ${currentPage === 1 ? 'disabled' : ''}`;
        prevBtn.setAttribute('aria-label', 'Halaman sebelumnya');
        prevBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>';
        prevBtn.disabled = currentPage === 1;
        prevBtn.addEventListener('click', () => { currentPage--; updateTable(); });
        buttonsDiv.appendChild(prevBtn);

        for (let i = 1; i <= totalPages; i++) {
            const pageBtn = document.createElement('button');
            pageBtn.type = 'button';
            pageBtn.className = `pagination-btn ${i === currentPage ? 'active' : ''}`;
            pageBtn.textContent = i;
            pageBtn.addEventListener('click', () => { currentPage = i; updateTable(); });
            buttonsDiv.appendChild(pageBtn);
        }

        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = `pagination-btn ${currentPage === totalPages ? 'disabled' : ''}`;
        nextBtn.setAttribute('aria-label', 'Halaman berikutnya');
        nextBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>';
        nextBtn.disabled = currentPage === totalPages;
        nextBtn.addEventListener('click', () => { currentPage++; updateTable(); });
        buttonsDiv.appendChild(nextBtn);

        paginationContainer.appendChild(buttonsDiv);

        document.getElementById('pageSizeSelect').addEventListener('change', function() {
            itemsPerPage = parseInt(this.value, 10);
            currentPage = 1;
            updateTable();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            filteredRows = rows.filter(row => {
                const cells = Array.from(row.cells).slice(1, 7);
                return cells.some(cell => cell.textContent.toLowerCase().includes(query));
            });

            const existingEmpty = tbody.querySelector('.search-empty');
            if (filteredRows.length === 0) {
                if (!existingEmpty) {
                    const emptyRow = document.createElement('tr');
                    emptyRow.className = 'search-empty';
                    emptyRow.innerHTML = '<td colspan="8" class="empty">Pencarian tidak ditemukan.</td>';
                    tbody.appendChild(emptyRow);
                }
            } else if (existingEmpty) {
                existingEmpty.remove();
            }

            currentPage = 1;
            updateTable();
        });
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            currentPage = 1;
            updateTable();
        });
    }

    updateTable();
});
</script>

</body>
</html>
