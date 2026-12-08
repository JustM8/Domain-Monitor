<style>
        :root,
        body[data-theme="light"] {
            --portal-bg: linear-gradient(180deg, #ebe9e2 0%, #e2e0d8 100%);
            --portal-surface: rgba(247, 245, 239, 0.94);
            --portal-surface-strong: #f5f2ec;
            --portal-border: rgba(92, 88, 80, 0.14);
            --portal-text: #232831;
            --portal-muted: #6e746f;
            --portal-primary: #51697d;
            --portal-primary-soft: rgba(81, 105, 125, 0.1);
            --portal-accent: #8a6750;
            --portal-sidebar-bg: linear-gradient(180deg, #252932, #1f232b);
            --portal-sidebar-border: rgba(255, 255, 255, 0.06);
            --portal-sidebar-text: #f2f1ec;
            --portal-sidebar-muted: rgba(242, 241, 236, 0.62);
        }

        body[data-theme="dark"] {
            --portal-bg: linear-gradient(180deg, #151920 0%, #10141b 100%);
            --portal-surface: rgba(22, 28, 38, 0.94);
            --portal-surface-strong: #1a2230;
            --portal-border: rgba(142, 155, 179, 0.12);
            --portal-text: #e8edf2;
            --portal-muted: #93a0b3;
            --portal-primary: #8ea2b9;
            --portal-primary-soft: rgba(142, 162, 185, 0.12);
            --portal-accent: #b38b70;
            --portal-sidebar-bg: linear-gradient(180deg, #11161e, #0d1219);
            --portal-sidebar-border: rgba(255, 255, 255, 0.05);
            --portal-sidebar-text: #edf1f5;
            --portal-sidebar-muted: rgba(237, 241, 245, 0.58);
        }

        html, body { min-height: 100%; }

        body.portal-body {
            background: var(--portal-bg);
            color: var(--portal-text);
            font-family: "Manrope", "Segoe UI", sans-serif;
            font-feature-settings: "liga" 1, "kern" 1;
            text-rendering: optimizeLegibility;
        }

        .portal-shell { min-height: 100vh; }

        .portal-sidebar {
            width: 280px;
            background: var(--portal-sidebar-bg);
            color: var(--portal-sidebar-text);
            border-right: 1px solid var(--portal-sidebar-border);
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .portal-sidebar .nav-link {
            color: var(--portal-sidebar-text);
            border-radius: 8px;
            padding: .62rem .7rem;
            margin-bottom: .2rem;
            font-size: .96rem;
        }

        .portal-sidebar .nav-link:hover,
        .portal-sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
        }

        .portal-main {
            min-width: 0;
            flex: 1;
        }

        .portal-topbar {
            background: var(--portal-surface);
            border: 1px solid var(--portal-border);
            border-radius: 14px;
            box-shadow: 0 8px 22px rgba(41, 35, 29, 0.05);
            position: sticky;
            top: .75rem;
            z-index: 20;
        }

        .portal-card,
        .portal-surface,
        .portal-dropdown {
            background: var(--portal-surface);
            border: 1px solid var(--portal-border);
            box-shadow: 0 8px 22px rgba(41, 35, 29, 0.04);
            border-radius: 14px;
        }

        .portal-soft { color: var(--portal-muted); }

        .portal-brand {
            color: var(--portal-sidebar-text);
            text-decoration: none;
        }

        .portal-brand-title,
        .portal-page-title {
            font-family: "Manrope", "Segoe UI", sans-serif;
            letter-spacing: -.03em;
        }

        .portal-brand-title {
            font-weight: 800;
            line-height: 1.05;
        }

        .portal-page-title {
            font-weight: 700;
        }

        .portal-chip {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            border-radius: 999px;
            padding: .38rem .7rem;
            background: rgba(61, 55, 48, 0.05);
            color: var(--portal-text);
            text-decoration: none;
            border: 1px solid rgba(61, 55, 48, 0.08);
        }

        .portal-chip:hover { color: var(--portal-text); }

        .portal-user-trigger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 999px;
            border: 0;
            background: #0f172a;
            color: #fff;
            font-weight: 700;
        }

        .portal-user-trigger:hover {
            color: #fff;
            background: #111827;
        }

        .portal-content { padding: 1rem; }

        .portal-section-label {
            font-size: .7rem;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--portal-sidebar-muted);
            margin-bottom: .7rem;
            font-weight: 700;
        }

        .portal-stat-card {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .75rem;
            padding: .9rem 1rem;
        }

        .portal-stat-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: .9rem;
            background: var(--portal-primary-soft);
            color: var(--portal-primary);
        }

        .portal-list-item {
            padding: .8rem;
            border-radius: 10px;
            border: 1px solid var(--portal-border);
            background: rgba(255, 255, 255, 0.28);
        }

        .portal-chart-wrap {
            padding: .8rem;
            border-radius: 10px;
            border: 1px solid var(--portal-border);
            background: var(--portal-surface-strong);
        }

        .portal-dropdown {
            min-width: 340px;
            padding: .6rem;
        }

        .portal-account-menu { position: relative; }
        .portal-account-menu > summary { list-style: none; cursor: pointer; }
        .portal-account-menu > summary::-webkit-details-marker { display: none; }
        .portal-account-menu > summary:focus-visible { outline: 3px solid var(--portal-primary); outline-offset: 3px; }
        .portal-account-menu > .portal-user-menu { position: absolute; right: 0; top: calc(100% + 8px); width: min(300px, 85vw); color: var(--portal-text); }
        .portal-section-label { border-top: 1px solid var(--portal-sidebar-border); }
        .portal-user-menu {
            min-width: 280px;
        }

        .portal-user-row {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .5rem .55rem .85rem;
        }

        .portal-user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #111827;
            color: #fff;
            font-weight: 700;
            flex-shrink: 0;
        }

        .portal-theme-switcher {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: .45rem;
            padding: .5rem .55rem;
        }

        .portal-theme-option {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .45rem;
            min-height: 42px;
            border-radius: 10px;
            border: 1px solid var(--portal-border);
            background: transparent;
            color: var(--portal-text);
        }

        .portal-theme-option.active {
            background: rgba(61, 55, 48, 0.08);
            border-color: rgba(61, 55, 48, 0.18);
        }

        body[data-theme="dark"] .portal-theme-option.active {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.14);
        }

        .portal-menu-link {
            display: flex;
            align-items: center;
            gap: .65rem;
            width: 100%;
            padding: .75rem .7rem;
            color: var(--portal-text);
            text-decoration: none;
            border-radius: 10px;
        }

        .portal-menu-link:hover {
            background: rgba(61, 55, 48, 0.05);
            color: var(--portal-text);
        }

        .portal-notification-item {
            display: block;
            padding: .7rem .8rem;
            border-radius: 10px;
            color: var(--portal-text);
            text-decoration: none;
        }

        .portal-notification-item:hover {
            background: rgba(61, 55, 48, 0.05);
            color: var(--portal-text);
        }

        .portal-content .card,
        .portal-content .table,
        .portal-content .modal-content {
            border-radius: 14px;
        }

        .portal-empty {
            color: var(--portal-muted);
            border: 1px dashed var(--portal-border);
            border-radius: 10px;
            padding: .9rem;
            background: rgba(255, 255, 255, 0.24);
        }

        .portal-toast-stack {
            z-index: 1090;
            width: min(420px, calc(100vw - 1.5rem));
            pointer-events: none;
        }

        .portal-toast-stack .toast {
            pointer-events: auto;
        }

        .table thead th {
            color: var(--portal-muted);
            font-size: .76rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            font-weight: 700;
        }

        .table tbody tr:hover {
            background: rgba(61, 55, 48, 0.03);
        }

        .form-control,
        .form-select {
            min-height: 44px;
            border-radius: 10px;
            border-color: rgba(104, 89, 70, 0.16);
            background: rgba(255, 255, 255, 0.85);
        }

        .portal-readonly {
            background: rgba(61, 55, 48, 0.03);
        }

        .portal-secret-field {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            letter-spacing: 0;
        }

        .portal-tags-box {
            position: relative;
            border: 1px solid rgba(104, 89, 70, 0.16);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.85);
            overflow: visible;
        }

        .portal-tags-input {
            width: 100%;
            border: 0;
            outline: 0;
            background: transparent;
            padding: .65rem .75rem;
            min-height: 44px;
        }

        .portal-tags-input::placeholder {
            color: var(--portal-muted);
        }

        .portal-tags-list {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            padding: .65rem .75rem;
            border-top: 1px solid rgba(104, 89, 70, 0.12);
            min-height: 52px;
        }

        .portal-tags-suggestions {
            position: absolute;
            left: 0;
            right: 0;
            top: calc(100% + 2px);
            z-index: 25;
            max-height: 260px;
            overflow-y: auto;
            background: var(--portal-surface);
            border: 1px solid rgba(104, 89, 70, 0.16);
            border-top: 0;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 18px 32px rgba(41, 35, 29, 0.12);
        }

        .portal-tags-suggestion {
            display: flex;
            align-items: center;
            gap: .55rem;
            width: 100%;
            padding: .6rem .75rem;
            border: 0;
            background: transparent;
            color: var(--portal-text);
            text-align: left;
        }

        .portal-tags-suggestion:hover,
        .portal-tags-suggestion.active {
            background: rgba(81, 105, 125, 0.08);
        }

        .portal-tags-empty {
            padding: .6rem .75rem;
            color: var(--portal-muted);
            font-size: .9rem;
        }

        .portal-tag {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            border-radius: 999px;
            padding: .4rem .7rem;
            background: rgba(81, 105, 125, 0.1);
            color: var(--portal-text);
            border: 1px solid rgba(81, 105, 125, 0.16);
            font-size: .9rem;
        }

        .portal-tag button {
            border: 0;
            background: transparent;
            padding: 0;
            line-height: 1;
            color: inherit;
        }

        .form-control-color {
            min-height: 44px;
            border-radius: 10px;
        }

        .btn {
            border-radius: 10px;
            font-weight: 500;
            letter-spacing: -.01em;
        }

        .btn-primary {
            background: var(--portal-primary);
            border-color: var(--portal-primary);
        }

        .btn-primary:hover,
        .btn-primary:focus {
            background: #874f34;
            border-color: #874f34;
        }

        .btn-outline-secondary {
            color: var(--portal-text);
            border-color: rgba(61, 55, 48, 0.16);
        }

        .badge.text-bg-light {
            background: rgba(61, 55, 48, 0.06) !important;
            color: var(--portal-text) !important;
        }

        h1, h2, h3, h4, h5, h6,
        .fw-semibold,
        .fw-bold {
            letter-spacing: -.02em;
        }

        @media (max-width: 991.98px) {
            .portal-shell { flex-direction: column; }
            .portal-sidebar {
                width: 100%;
                border-right: 0;
                border-bottom: 1px solid var(--portal-sidebar-border);
                position: static;
                height: auto;
            }
            .portal-topbar { position: static; }
            .portal-content { padding: .75rem; }
            .portal-dropdown { min-width: min(92vw, 340px); }
        }
    </style>
