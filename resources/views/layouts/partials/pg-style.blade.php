
        .pg { --bg: #ffffff; --bg2: #fafafa; --bg3: #f4f4f5; --line: #e4e4e7; --line2: #f0f0f2; --tx: #09090b; --tx2: #52525b; --tx3: #a1a1aa; --acc: #4f46e5; --acc-soft: rgba(79, 70, 229, .08); --ok: #16a34a; --warn: #d97706; --off: #a1a1aa; color: var(--tx); }
        .dark .pg { --bg: #09090b; --bg2: #0f0f12; --bg3: #18181b; --line: #27272a; --line2: #1c1c20; --tx: #fafafa; --tx2: #a1a1aa; --tx3: #71717a; --acc: #818cf8; --acc-soft: rgba(129, 140, 248, .12); --ok: #4ade80; --warn: #fbbf24; --off: #52525b; }
        .pg [x-cloak] { display: none !important; }
        .pg i[data-lucide], .pg svg.lucide { width: 16px; height: 16px; flex-shrink: 0; }

        .pg-flash { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-radius: 12px; font-size: 13px; margin-bottom: 18px; }
        .pg-flash-ok { background: rgba(22, 163, 74, .08); color: var(--ok); }
        .pg-flash-err { background: rgba(225, 29, 72, .08); color: #e11d48; }

        .pg-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 24px; }
        .pg-head h1 { font-size: 24px; font-weight: 700; letter-spacing: -.02em; }
        .pg-head p { margin-top: 4px; font-size: 13px; color: var(--tx2); }
        .pg-kpis { display: flex; background: var(--bg); border: 1px solid var(--line); border-radius: 14px; overflow: hidden; }
        .pg-kpi { padding: 10px 18px; min-width: 104px; }
        .pg-kpi + .pg-kpi { border-inline-start: 1px solid var(--line); }
        .pg-kpi span { display: block; font-size: 11.5px; color: var(--tx2); }
        .pg-kpi b { display: block; margin-top: 2px; font-size: 20px; font-weight: 700; letter-spacing: -.02em; }
        .pg-kpi b em { font-style: normal; font-size: 13px; font-weight: 500; color: var(--tx3); margin-inline-start: 2px; }
        .pg-kpi b.is-ok { color: var(--ok); }
        .pg-kpi b.is-warn { color: var(--warn); }

        .pg-layout { display: grid; grid-template-columns: 272px minmax(0, 1fr); gap: 20px; align-items: start; }
        @media (max-width: 1023px) { .pg-layout { grid-template-columns: minmax(0, 1fr); } }

        .pg-nav { position: sticky; top: 84px; background: var(--bg); border: 1px solid var(--line); border-radius: 16px; padding: 8px; }
        .pg-nav-group { padding: 10px 10px 6px; font-size: 11px; font-weight: 600; color: var(--tx3); }
        .pg-nav-item { width: 100%; display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 11px; text-align: start; transition: background .15s; }
        .pg-nav-item:hover { background: var(--bg3); }
        .pg-nav-item.is-active { background: var(--acc-soft); }
        .pg-nav-item.is-active .pg-nav-text b { color: var(--acc); }
        .pg-nav-text { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 1px; }
        .pg-nav-text b { font-size: 13.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pg-nav-plat { display: flex; gap: 4px; }
        .pg-nav-plat i[data-lucide], .pg-nav-plat svg { width: 13px !important; height: 13px !important; color: var(--line); }
        .pg-nav-plat .is-on { color: var(--tx2) !important; }
        @media (max-width: 1023px) {
            .pg-nav { position: static; display: flex; overflow-x: auto; gap: 4px; }
            .pg-nav-group { display: none; }
            .pg-nav-item { width: auto; flex-shrink: 0; }
            .pg-nav-plat { display: none; }
        }

        .pg-logo { display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; background: #fff; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; }
        .pg-logo img { width: 72%; height: 72%; object-fit: contain; }
        .pg-logo svg { width: 58%; height: 58%; }
        .pg-logo-dark { background: #000; border-color: #000; }
        .pg-logo-sm { width: 34px; height: 34px; border-radius: 9px; }
        .pg-logo-lg { width: 52px; height: 52px; border-radius: 14px; }

        .pg-state { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: var(--tx2); }
        .pg-state i { width: 7px; height: 7px; border-radius: 999px; background: var(--off); }
        .pg-state.is-live i { background: var(--ok); box-shadow: 0 0 0 3px rgba(22, 163, 74, .15); }
        .pg-state.is-setup i { background: var(--warn); box-shadow: 0 0 0 3px rgba(217, 119, 6, .15); }
        .pg-state-pill { padding: 3px 10px 3px 8px; border-radius: 999px; background: var(--bg3); font-weight: 500; }
        .pg-state-pill.is-live { color: var(--ok); background: rgba(22, 163, 74, .1); }
        .pg-state-pill.is-setup { color: var(--warn); background: rgba(217, 119, 6, .1); }

        .pg-main { display: flex; flex-direction: column; gap: 20px; min-width: 0; }
        .pg-panel { background: var(--bg); border: 1px solid var(--line); border-radius: 16px; overflow: hidden; }
        .pg-panel-head { display: flex; align-items: center; gap: 16px; padding: 22px 24px; }
        .pg-panel-title { flex: 1; min-width: 0; }
        .pg-title-line { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .pg-title-line h2 { font-size: 18px; font-weight: 700; letter-spacing: -.01em; }
        .pg-panel-title p { margin-top: 3px; font-size: 13px; color: var(--tx2); }

        .pg-switch { display: inline-flex; align-items: center; gap: 10px; cursor: pointer; user-select: none; }
        .pg-switch input { position: absolute; opacity: 0; pointer-events: none; }
        .pg-switch-track { position: relative; width: 44px; height: 26px; border-radius: 999px; background: var(--line); transition: background .2s; }
        .pg-switch-track span { position: absolute; top: 3px; inset-inline-start: 3px; width: 20px; height: 20px; border-radius: 999px; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .25); transition: transform .22s cubic-bezier(.34, 1.4, .64, 1); }
        .pg-switch input:checked + .pg-switch-track { background: var(--ok); }
        .pg-switch input:checked + .pg-switch-track span { transform: translateX(18px); }
        [dir="rtl"] .pg-switch input:checked + .pg-switch-track span { transform: translateX(-18px); }
        .pg-switch input:focus-visible + .pg-switch-track { outline: 2px solid var(--acc); outline-offset: 2px; }
        .pg-switch-label { font-size: 13px; font-weight: 500; color: var(--tx2); }

        .pg-alert { display: flex; gap: 10px; margin: 0 24px 18px; padding: 12px 14px; border-radius: 12px; background: rgba(217, 119, 6, .08); color: var(--warn); font-size: 12.5px; }
        .pg-alert b { display: block; font-weight: 600; }
        .pg-alert span { display: block; margin-top: 2px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11.5px; color: var(--tx2); word-break: break-all; }

        .pg-rows { border-top: 1px solid var(--line); }
        .pg-row { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 24px; padding: 22px 24px; }
        .pg-row + .pg-row { border-top: 1px solid var(--line2); }
        .pg-row-label h3 { font-size: 13.5px; font-weight: 600; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .pg-row-label p { margin-top: 4px; font-size: 12.5px; line-height: 1.5; color: var(--tx2); }
        .pg-row-body { min-width: 0; }
        @media (max-width: 767px) { .pg-row { grid-template-columns: minmax(0, 1fr); gap: 12px; } }

        .pg-chips { display: flex; flex-wrap: wrap; gap: 8px; }
        .pg-chip input { position: absolute; opacity: 0; pointer-events: none; }
        .pg-chip > span { display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 12px; border-radius: 10px; border: 1px solid var(--line); background: var(--bg); font-size: 13px; font-weight: 500; color: var(--tx2); cursor: pointer; transition: all .15s; }
        .pg-chip > span:hover { border-color: var(--tx3); }
        .pg-chip-check { width: 14px; height: 14px; display: none; }
        .pg-chip input:checked + span { border-color: var(--acc); background: var(--acc-soft); color: var(--acc); }
        .pg-chip input:checked + span .pg-chip-check { display: block; }
        .pg-chip input:focus-visible + span { outline: 2px solid var(--acc); outline-offset: 2px; }
        .pg-note { display: flex; gap: 8px; margin-top: 12px; font-size: 12px; line-height: 1.55; color: var(--tx2); }
        .pg-note i[data-lucide], .pg-note svg { width: 14px !important; height: 14px !important; margin-top: 2px; color: var(--tx3); }

        .pg-fields label.block { text-transform: none !important; font-size: 12.5px !important; font-weight: 500 !important; color: var(--tx) !important; letter-spacing: 0; }
        .pg-fields input:not([type=checkbox]), .pg-fields textarea, .pg-fields select, .pg-input { width: 100%; background: var(--bg) !important; border: 1px solid var(--line) !important; border-radius: 10px !important; color: var(--tx) !important; box-shadow: 0 1px 2px rgba(0, 0, 0, .04); transition: border-color .15s, box-shadow .15s; }
        .pg-input { height: 40px; padding: 0 12px; font-size: 13px; }
        .pg-fields input[readonly], .pg-fields #appstore-verify-url { background: var(--bg2) !important; }
        .pg-fields input:focus, .pg-fields textarea:focus, .pg-fields select:focus, .pg-input:focus { outline: none; border-color: var(--acc) !important; box-shadow: 0 0 0 3px var(--acc-soft) !important; }
        .pg-fields .text-\[11px\] { color: var(--tx2) !important; line-height: 1.55; }

        .pg-copy { display: flex; align-items: center; gap: 8px; padding: 6px 6px 6px 12px; border: 1px solid var(--line); border-radius: 10px; background: var(--bg2); }
        .pg-copy code { flex: 1; min-width: 0; font-size: 12px; color: var(--tx); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pg-copy button { display: inline-flex; align-items: center; gap: 6px; height: 30px; padding: 0 10px; border-radius: 8px; background: var(--bg); border: 1px solid var(--line); font-size: 12px; font-weight: 500; color: var(--tx); }
        .pg-copy button:hover { background: var(--bg3); }
        .pg-copy i[data-lucide], .pg-copy svg { width: 13px !important; height: 13px !important; }

        .pg-guide { border: 1px solid var(--line); border-radius: 12px; background: var(--bg2); }
        .pg-guide summary { display: flex; align-items: center; gap: 10px; padding: 12px 14px; cursor: pointer; list-style: none; font-size: 13px; font-weight: 500; }
        .pg-guide summary::-webkit-details-marker { display: none; }
        .pg-guide summary span { flex: 1; }
        .pg-guide summary i[data-lucide], .pg-guide summary svg { color: var(--tx2); }
        .pg-guide-chev { transition: transform .2s; }
        .pg-guide[open] .pg-guide-chev { transform: rotate(180deg); }
        .pg-guide-body { padding: 4px 16px 16px; border-top: 1px solid var(--line); }
        .pg-guide-body > div { margin-top: 12px !important; }
        .pg-guide-body a, .pg-guide-body .text-indigo-600 { color: var(--acc) !important; font-weight: 600; }
        .pg-guide-body a:hover { text-decoration: underline; }

        .pg-foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 24px; background: var(--bg2); border-top: 1px solid var(--line); font-size: 12.5px; color: var(--tx2); }
        .pg-btn { display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 16px; border-radius: 10px; background: var(--tx); color: var(--bg); font-size: 13px; font-weight: 600; transition: opacity .15s, transform .1s; }
        .pg-btn:hover { opacity: .88; }
        .pg-btn:active { transform: scale(.98); }
        .pg-btn i[data-lucide], .pg-btn svg { width: 15px !important; height: 15px !important; }
        .pg-btn-ghost { background: var(--bg); color: var(--tx); border: 1px solid var(--line); }
        .pg-btn-ghost:hover { background: var(--bg3); opacity: 1; }

        .pg-panel-sm .pg-row-solo { padding: 20px 24px; }
        .pg-inline { display: flex; align-items: center; gap: 8px; }
        .pg-tag { font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 6px; background: var(--acc-soft); color: var(--acc); }
    