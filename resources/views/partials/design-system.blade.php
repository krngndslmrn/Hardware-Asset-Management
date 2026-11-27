<style>
    :root {
        color-scheme: light;
        --nexus-navy: #1d3154;
        --nexus-navy-deep: #14233d;
        --nexus-blue: #425f8a;
        --nexus-slate: #475569;
        --nexus-border: #e2e8f0;
        --nexus-surface: #ffffff;
        --nexus-canvas: #f8fafc;
        --nexus-shadow: 0 2px 12px rgb(15 23 42 / 4%);
    }

    html {
        background: var(--nexus-canvas);
        scroll-behavior: smooth;
    }

    body {
        min-height: 100%;
        background: var(--nexus-canvas);
        color: #334155;
        font-family: Inter, "Segoe UI", ui-sans-serif, system-ui, sans-serif;
        text-rendering: optimizeLegibility;
        -webkit-font-smoothing: antialiased;
    }

    body .bg-indigo-50 {
        background-color: #eef2f8;
    }

    body .bg-indigo-100 {
        background-color: #e2e8f2;
    }

    body .text-indigo-800,
    body .text-indigo-700,
    body .text-indigo-600 {
        color: var(--nexus-blue);
    }

    body .border-indigo-200 {
        border-color: #cbd6e5;
    }

    ::selection {
        background: #dbe5f2;
        color: var(--nexus-navy-deep);
    }

    :focus-visible {
        outline: 3px solid rgb(66 95 138 / 38%);
        outline-offset: 2px;
    }

    main :where(h1, h2, h3, h4) {
        color: var(--nexus-navy-deep);
        text-wrap: pretty;
    }

    main :where(article, section) > [class*="border-b"] {
        border-color: #edf1f5;
    }

    main :where(article, section)[class*="bg-white"][class*="border"] {
        border-color: var(--nexus-border);
        box-shadow: var(--nexus-shadow);
    }

    main :where(input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), select, textarea) {
        border-color: #cbd5e1;
        border-radius: 0.625rem;
        background-color: #fff;
        color: #1e293b;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    main :where(input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), select, textarea)::placeholder {
        color: #94a3b8;
    }

    main :where(input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), select, textarea):focus {
        border-color: #7188ad;
        outline: none;
        box-shadow: 0 0 0 3px rgb(66 95 138 / 13%);
    }

    main :where(input[type="checkbox"], input[type="radio"]) {
        accent-color: var(--nexus-navy);
    }

    main :where(button, a)[class*="bg-indigo-600"],
    main :where(button, a)[class*="bg-indigo-500"] {
        background-color: var(--nexus-navy);
    }

    main :where(button, a)[class*="bg-indigo-600"]:hover,
    main :where(button, a)[class*="bg-indigo-500"]:hover {
        background-color: var(--nexus-navy-deep);
    }

    main :where(a)[class*="text-indigo-700"],
    main :where(a)[class*="text-indigo-600"] {
        color: var(--nexus-blue);
    }

    main :where(a)[class*="text-indigo-700"]:hover,
    main :where(a)[class*="text-indigo-600"]:hover {
        color: var(--nexus-navy-deep);
    }

    main table {
        display: block;
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        border-collapse: separate;
        border-spacing: 0;
        white-space: nowrap;
        scrollbar-color: #cbd5e1 transparent;
        scrollbar-width: thin;
    }

    main table thead {
        background-color: #f8fafc;
    }

    main table th {
        color: #64748b;
        font-size: 0.7rem;
        font-weight: 650;
        letter-spacing: 0.055em;
        text-transform: uppercase;
    }

    main table :where(th, td) {
        border-color: #edf1f5;
    }

    main table tbody tr {
        transition: background-color 120ms ease;
    }

    main table tbody tr:hover {
        background-color: #f8fafc;
    }

    main :where([role="alert"]) {
        border-radius: 0.75rem;
    }

    main :where(button, a, summary) {
        -webkit-tap-highlight-color: transparent;
    }

    @media (max-width: 640px) {
        main {
            overflow-wrap: anywhere;
        }

        main table {
            font-size: 0.8125rem;
        }

        main :where(button, a[class*="inline-flex"]) {
            min-height: 2.5rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        *,
        *::before,
        *::after {
            scroll-behavior: auto !important;
            transition-duration: 0.01ms !important;
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
        }
    }
</style>
