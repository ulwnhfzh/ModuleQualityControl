@extends('layouts.app')

@section('content')
<style>
    .dash { display: flex; flex-direction: column; gap: 20px; padding-bottom: 32px; width: 100%; }
    .dash-hero {
        border-radius: 16px; padding: 24px; color: #ffffff;
        background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 60%, #38bdf8 100%);
        display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between;
        box-shadow: 0 10px 25px rgba(30, 58, 138, .18);
    }
    .dash-hero small { display: block; font-size: 12px; letter-spacing: .14em; text-transform: uppercase; opacity: .85; font-weight: 600; }
    .dash-hero h1 { margin: 4px 0 0; font-size: 28px; font-weight: 700; }
    .dash-hero p { margin: 4px 0 0; font-size: 14px; opacity: .9; }
    .dash-hero select {
        background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 10px;
        padding: 8px 12px; font-size: 14px; font-weight: 600; min-width: 110px;
    }
    .dash-month-filter { display: grid; grid-template-columns: max-content repeat(13, minmax(0, 1fr)); align-items: center; gap: 8px; padding: 12px 16px; border: 1px solid #e2e8f0; border-radius: 12px; background: linear-gradient(110deg, #ffffff 0%, #f8fbff 100%); }
    .dash-month-filter-label { margin-right: 4px; color: #475569; font-size: 12px; font-weight: 700; }
    .dash-month-button { display: inline-flex; min-width: 0; min-height: 36px; align-items: center; justify-content: center; padding: 7px 8px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #475569; font-size: 12px; font-weight: 600; text-decoration: none; transition: .15s ease; }
    .dash-month-button:hover { border-color: #93c5fd; background: #eff6ff; }
    .dash-month-button.active { border-color: #2563eb; background: #2563eb; color: #fff; }
    .dash-section-heading { margin: 0 0 -8px; }
    .dash-section-heading h2 { margin: 0; color: #0f172a; font-size: 16px; font-weight: 700; }
    .dash-section-heading p { margin: 4px 0 0; color: #64748b; font-size: 12px; line-height: 1.5; }
    .dash-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr)); gap: 14px; }
    .dash-kpi-card { min-width: 0; padding: 16px 18px; border: 1px solid #e2e8f0; border-left: 4px solid var(--kpi-color); border-radius: 12px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .05); }
    .dash-kpi-card span { display: block; color: #64748b; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
    .dash-kpi-card strong { display: block; margin-top: 7px; color: var(--kpi-color); font-size: 30px; font-weight: 800; line-height: 1.1; }
    .dash-kpi-card small { display: block; margin-top: 5px; color: #94a3b8; font-size: 11px; line-height: 1.4; }
    .dash-kpi-detail-toggle { margin-top: 10px; padding: 0; border: 0; background: transparent; color: #2563eb; font: inherit; font-size: 11px; font-weight: 700; cursor: pointer; }
    .dash-kpi-detail-toggle:hover { text-decoration: underline; }
    .calibration-detail { padding: 16px; }
    .calibration-detail-filters { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
    .calibration-detail-filters label { display: grid; gap: 5px; color: #64748b; font-size: 11px; font-weight: 700; }
    .calibration-detail-filters select { min-width: 180px; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #0f172a; font: inherit; font-size: 12px; }
    .calibration-detail-table-wrap { overflow-x: auto; margin-top: 12px; }
    .calibration-detail .dash-table { min-width: 680px; }
    .dash-chart-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr)); gap: 16px; }
    .dash-chart-card { min-width: 0; min-height: 320px; padding: 18px; border: 1px solid #e2e8f0; border-radius: 14px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .05); }
    .dash-chart-card h3 { margin: 0; color: #0f172a; font-size: 14px; font-weight: 700; }
    .dash-chart-card p { margin: 4px 0 12px; color: #64748b; font-size: 11px; line-height: 1.4; }
    .dash-chart-heading { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; }
    .dash-chart-heading > div:first-child { min-width:0; }
    .dash-chart-tools { display:flex; flex-wrap:wrap; align-items:center; justify-content:flex-end; gap:6px; }
    .dash-chart-tools label { display:inline-flex; align-items:center; gap:4px; color:#64748b; font-size:9px; font-weight:600; white-space:nowrap; }
    .dash-chart-tools input { width:23px; height:22px; padding:1px; border:1px solid #dbe3eb; border-radius:4px; background:#fff; cursor:pointer; }
    .dash-chart-edit { padding:5px 7px; border:1px solid #dbe3eb; border-radius:5px; background:#fff; color:#1d4ed8; font:inherit; font-size:9px; white-space:nowrap; cursor:pointer; }
    .dash-chart-edit:hover { background:#eff6ff; }
    .dash-chart-canvas { position: relative; height: 250px; width: 100%; }
    @media(max-width:700px) { .dash-chart-heading { flex-direction:column; } .dash-chart-tools { justify-content:flex-start; } }
    .dash-chart-empty { display: flex; min-height: 190px; align-items: center; justify-content: center; padding: 20px; border: 1px dashed #cbd5e1; border-radius: 10px; background: #f8fafc; color: #64748b; font-size: 12px; line-height: 1.5; text-align: center; }
    .dash-advanced summary { color: #1d4ed8; font-size: 13px; font-weight: 700; cursor: pointer; }
    .dash-advanced[open] summary { margin-bottom: 16px; }

    .dash-expiry-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr));
        gap: 16px; align-items: stretch; width: 100%;
    }
    .dash-expiry-card {
        min-width: 0; background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #e11d48;
        border-radius: 12px; padding: 16px 18px; display: flex; flex-direction: column;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
        font: inherit; color: inherit; text-align: left; cursor: pointer; width: 100%;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .dash-expiry-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(15, 23, 42, .08); }
    .dash-expiry-card.aktif { box-shadow: 0 0 0 2px #e11d48; }
    .dash-expiry-card > span { display: block; }
    .dash-expiry-card .title {
        min-height: 28px; margin-bottom: 10px; color: #475569; font-size: 11px; font-weight: 700;
        letter-spacing: .6px; text-transform: uppercase;
    }
    .dash-expiry-card .num { color: #e11d48; font-size: 34px; font-weight: 800; line-height: 1; }
    .dash-expiry-card .desc { margin: 6px 0 0; color: #64748b; font-size: 12px; line-height: 1.4; }
    .dash-summary-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
        gap: 16px; align-items: stretch; width: 100%;
    }
    .dash-summary-card {
        min-width: 0; background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid var(--card-color);
        border-radius: 12px; padding: 16px 18px; display: flex; flex-direction: column;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
    }
    .dash-summary-card .title {
        margin-bottom: 8px; color: #334155; font-size: 13px; font-weight: 700;
    }
    .dash-summary-card .big { color: var(--card-color); font-size: 34px; font-weight: 800; line-height: 1; }
    .dash-summary-card .desc { margin: 6px 0 12px; color: #64748b; font-size: 12px; line-height: 1.45; }
    .dash-summary-card .items { border-top: 1px solid #f1f5f9; padding-top: 4px; }
    .dash-summary-card .item {
        display: flex; justify-content: space-between; align-items: baseline; gap: 8px;
        padding: 7px 0; border-bottom: 1px dashed #e2e8f0; font-size: 13px;
    }
    .dash-summary-card .item:last-child { border-bottom: none; }
    .dash-summary-card .item span { color: #334155; }
    .dash-summary-card .item span small { display: block; color: #94a3b8; font-size: 11px; }
    .dash-summary-card .item b { color: var(--card-color); font-size: 16px; font-weight: 800; white-space: nowrap; }
    .dash-summary-card .item b.na { color: #94a3b8; font-size: 11px; font-weight: 600; }
    .dash-summary-card .section-label {
        margin: 14px 0 2px; color: #94a3b8; font-size: 11px; font-weight: 700;
        letter-spacing: .4px; text-transform: uppercase;
    }
    .dash-summary-card .note {
        margin-top: 10px; padding: 7px 9px; border: 1px solid #fde68a; border-radius: 8px;
        background: #fffbeb; color: #92400e; font-size: 11px; line-height: 1.4;
    }
    .dash-summary-card .source { margin-top: 12px; color: #94a3b8; font-size: 10px; line-height: 1.4; }
    .status-summary-item { padding: 9px 0; border-bottom: 1px solid #f1f5f9; }
    .status-summary-item:last-child { border-bottom: 0; }
    .status-summary-item > strong { display: block; margin-bottom: 6px; color: #475569; font-size: 11px; font-weight: 700; }
    .status-summary-counts { display: flex; flex-wrap: wrap; gap: 7px; }
    .status-summary-counts span { display: inline-flex; gap: 4px; align-items: center; padding: 4px 7px; border-radius: 6px; font-size: 11px; }
    .status-summary-counts .ok { color: #047857; background: #ecfdf5; }
    .status-summary-counts .ng { color: #be123c; background: #fff1f2; }
    .dash-split { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 16px; }
    .dash-panel {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
    }
    .dash-panel h2 { margin: 0; font-size: 17px; font-weight: 700; color: #0f172a; }
    .dash-panel .desc { margin: 4px 0 0; font-size: 13px; color: #64748b; }
    .dash-head { display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: flex-start; }
    .dash-head select {
        border: 1px solid #cbd5e1; border-radius: 10px; padding: 8px 12px; font-size: 14px;
        font-weight: 600; color: #0f172a; background: #ffffff; min-width: 240px;
    }
    .legend { display: flex; flex-wrap: wrap; gap: 14px; align-items: center; font-size: 12px; color: #475569; margin-top: 12px; }
    .legend i { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
    .legend b { color: #0f172a; }
    .chart-box { position: relative; height: 320px; margin-top: 8px; }
    .chart-empty {
        position: absolute; inset: 0; display: none; align-items: center; justify-content: center;
        color: #64748b; font-size: 14px;
    }

    .top-item { margin-top: 14px; }
    .top-row { display: flex; justify-content: space-between; font-size: 13px; color: #0f172a; font-weight: 600; }
    .top-row span:last-child { color: #64748b; font-weight: 500; }
    .bar-track { height: 8px; background: #e2e8f0; border-radius: 999px; margin-top: 6px; overflow: hidden; }
    .bar-fill { height: 8px; border-radius: 999px; background: linear-gradient(90deg, #38bdf8, #2563eb); }

    .dash-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .dash-table th {
        text-align: left; font-size: 11px; letter-spacing: .06em; text-transform: uppercase;
        color: #64748b; padding: 10px 8px; border-bottom: 2px solid #e2e8f0;
    }
    .dash-table td { padding: 11px 8px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .dash-table .nama { font-weight: 700; color: #0f172a; }
    .dash-table .sub { display: block; font-size: 11px; color: #94a3b8; font-weight: 500; }
    .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
    .pill-rose { background: #ffe4e6; color: #be123c; }
    .pill-amber { background: #fef3c7; color: #b45309; }
    .link { font-size: 13px; font-weight: 600; color: #2563eb; text-decoration: none; }
    .link:hover { text-decoration: underline; }
    .empty { text-align: center; padding: 28px 8px; color: #64748b; font-size: 14px; }

    .act { list-style: none; margin: 0; padding: 0; }
    .act li { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
    .act li:last-child { border-bottom: none; }
    .act .waktu { color: #94a3b8; font-size: 12px; white-space: nowrap; }

    @media (max-width: 1100px) {
        .dash-split { grid-template-columns: 1fr; }
    }
    @media (max-width: 720px) {
        .dash-hero h1 { font-size: 22px; }
    }
    /* Compact, consistent dashboard layout across desktop and mobile. */
    .dash { gap: 14px; padding-bottom: 24px; }
    .dash-hero { padding: 18px 22px; border-radius: 12px; }
    .dash-kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .dash-kpi-card { padding: 14px 16px; }
    .dash-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .dash-expiry-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; }
    .dash-chart-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .dash-chart-card { min-height: 290px; padding: 15px; border-radius: 12px; }
    .dash-chart-canvas { height: 220px; }
    .dash-panel { padding: 16px; border-radius: 12px; }
    .dash-split { grid-template-columns: minmax(0, 1.7fr) minmax(260px, .8fr); gap: 14px; }
    .dash-head select { min-width: 200px; }
    @media (max-width: 1100px) {
        .dash-expiry-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .dash-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dash-summary-grid, .dash-chart-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dash-split { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .dash { gap: 12px; }
        .dash-hero { padding: 16px; }
        .dash-hero h1 { font-size: 22px; }
        .dash-kpi-grid, .dash-summary-grid, .dash-chart-grid, .dash-expiry-grid { grid-template-columns: 1fr; }
        .dash-chart-card { min-height: 250px; }
        .dash-chart-canvas { height: 190px; }
        .dash-head select { width: 100%; min-width: 0; }
    }
    /* Four inspection families follow the supplied QC dashboard mockup. */
    .dash-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .dash-summary-card { border: 1px solid #dfe7e3; border-radius: 10px; padding: 16px; }
    .dash-summary-card .title { color: #20313c; font-size: 14px; }
    .dash-summary-card .big { font-size: 27px; }
    .dash-summary-card .desc { margin-bottom: 8px; }
    .dash-summary-card .item { font-size: 12px; }
    .dash-summary-card .item b { font-size: 14px; }
    .dash-summary-card .status-summary-item { padding: 7px 0; }
    .dash-summary-card .status-summary-counts span { font-size: 12px; }
    .dash-summary-card .status-summary-counts .belum { color: #53666e; background: #f1f5f4; }
    @media (max-width: 640px) { .dash-summary-grid { grid-template-columns: 1fr; } }
    /* Layout matches the compact two-panel QC reference. */
    .dash { gap: 10px; max-width: 1500px; margin: 0 auto; color: #20313c; }
    .dash-hero { padding: 14px 18px; border-radius: 9px; background: #fff; color: #20313c; box-shadow: none; border: 1px solid #dfe7e3; }
    .dash-hero small { color: #168d83; opacity: 1; font-size: 9px; }
    .dash-hero h1 { font-size: 21px; }
    .dash-hero p { color: #728189; opacity: 1; font-size: 11px; }
    .dash-month-filter { padding: 9px 12px; border-radius: 8px; gap: 5px; }
    .dash-month-button { min-width: 0; padding: 5px 8px; font-size: 10px; border-radius: 5px; }
    .dash-kpi-grid { display: none; }
    .dash-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 7px; margin: 0; }
    .dash-summary-card { padding: 10px; border: 1px solid #dbe5ec; border-radius: 6px; box-shadow: none; }
    .dash-summary-card .title { font-size: 10px; margin-bottom: 4px; }
    .dash-summary-card .big { font-size: 21px; }
    .dash-summary-card .desc { font-size: 8px; margin: 3px 0 5px; }
    .dash-summary-card .item { font-size: 8px; padding: 4px 0; }
    .dash-summary-card .item b { font-size: 9px; }
    .dash-summary-card .section-label { font-size: 8px; margin-top: 6px; }
    .dash-summary-card .status-summary-counts { gap: 4px; }
    .dash-summary-card .status-summary-counts span { font-size: 8px; padding: 3px 5px; }
    .dash-summary-card .status-summary-counts .belum { color: #53666e; background: #f1f5f4; }
    .dash-main-panels { display: grid; grid-template-columns: 1.2fr .9fr; gap: 10px; }
    .dash-main-panels > .dash-panel { min-width: 0; padding: 12px; border-radius: 8px; box-shadow: none; border-color: #dfe7e3; }
    .dash-panel h2 { margin: 0; font-size: 12px; font-weight: 700; color: #0f172a; }
    .dash-panel .desc { font-size: 9px; }
    .dash-workflow { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 7px; }
    .dash-workflow-card { border: 1px solid #dce8e3; background:#f4f8f6; border-radius:6px; padding:9px; }
    .dash-workflow-card small { color:#788781; font-size:8px; font-weight:700; }
    .dash-workflow-card b { display:block; font-size:17px; margin:4px 0; }
    .dash-workflow-card span { font-size:8px; color:#788781; }
    .dash-expiry-grid { grid-template-columns: repeat(5,minmax(0,1fr)); gap:7px; }
    .dash-expiry-card { padding:9px; border-radius:6px; box-shadow:none; }
    .dash-expiry-card .title { font-size:8px; min-height:22px; margin-bottom:4px; }
    .dash-expiry-card .num { font-size:20px; }
    .dash-expiry-card .desc { font-size:8px; }
    .dash-chart-grid { grid-template-columns: repeat(2,minmax(0,1fr)); gap:7px; }
    .dash-chart-card { min-height:170px; padding:10px; border-radius:7px; box-shadow:none; }
    .dash-chart-card h3 { font-size:10px; }
    .dash-chart-card p { font-size:8px; margin-bottom:5px; }
    .dash-chart-canvas { height:130px; }

    .dash-advanced { margin-top: -4px; padding:10px 12px; }
    .dash-advanced summary { font-size:10px; }
    .dash-split { grid-template-columns:1.5fr 1fr; gap:10px; }
    #kalibrasiDetail { display:none !important; }
    .dash .dash-panel { padding:12px; border-radius:8px; box-shadow:none; }
    .dash .dash-table { font-size:9px; }
    .dash .dash-table th,.dash .dash-table td { padding:6px; }
    @media(max-width:900px) { .dash-main-panels { grid-template-columns:1fr; } .dash-expiry-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    @media(max-width:640px) { .dash-summary-grid,.dash-chart-grid { grid-template-columns:1fr; } .dash-chart-grid .dash-chart-card:nth-child(3) { grid-column:auto; } .dash-expiry-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } .dash-workflow { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    /* Responsive typography and spacing, aligned with the app's Inter typeface. */
    .dash { font-family: Inter, ui-sans-serif, system-ui, sans-serif; font-size: 13px; line-height: 1.45; gap: 12px; padding-bottom: 28px; }
    .dash-hero { padding: 16px 20px; }
    .dash-hero small { font-size: 10px; letter-spacing: .12em; }
    .dash-hero h1 { font-size: clamp(20px, 2vw, 25px); line-height: 1.25; }
    .dash-hero p { font-size: 12px; line-height: 1.5; }
    .dash-hero select { font: inherit; font-size: 12px; min-width: 120px; }
    .dash-month-filter { gap: 6px; }
    .dash-month-filter-label { font-size: 11px; }
    .dash-month-button { font-family: inherit; font-size: 11px; padding: 6px 9px; }
    .dash-main-panels { grid-template-columns: minmax(0, 1.12fr) minmax(0, .88fr); gap: 12px; }
    .dash-main-panels > .dash-panel { padding: 15px; }
    .dash-main-panels .dash-summary-grid { gap: 9px; }
    .dash-summary-card { padding: 12px; }
    .dash-summary-card .title { font-size: 11px; line-height: 1.35; }
    .dash-summary-card .big { font-size: clamp(20px, 2vw, 25px); }
    .dash-summary-card .desc { font-size: 10px; line-height: 1.4; }
    .dash-summary-card .item { font-size: 10px; line-height: 1.4; }
    .dash-summary-card .item b { font-size: 10px; }
    .dash-summary-card .status-summary-counts { gap: 5px; }
    .dash-summary-card .status-summary-counts span { font-size: 10px; padding: 4px 6px; }
    .dash-main-panels > .dash-panel > .dash-head { margin-bottom: 10px; }
    .dash-panel h2 { font-size: 14px; line-height: 1.35; }
    .dash-panel .desc { font-size: 11px; line-height: 1.45; }
    .dash-workflow { gap: 9px; }
    .dash-workflow-card { padding: 11px; }
    .dash-workflow-card small,.dash-workflow-card span { font-size: 10px; }
    .dash-workflow-card b { font-size: 20px; }
    .dash-expiry-grid { gap: 9px; }
    .dash-expiry-card { padding: 11px; }
    .dash-expiry-card .title { font-size: 9px; line-height: 1.35; min-height: 25px; }
    .dash-expiry-card .num { font-size: 24px; }
    .dash-expiry-card .desc { font-size: 10px; line-height: 1.4; }
    .dash-chart-grid { gap: 10px; }
    .dash-chart-card { min-height: 220px; padding: 13px; }
    .dash-chart-card h3 { font-size: 12px; }
    .dash-chart-card p { font-size: 10px; line-height: 1.45; }
    .dash-chart-canvas { height: clamp(155px, 18vw, 220px); }
    .dash-advanced { padding: 14px; }
    .dash-advanced h2 { margin-bottom: 4px; }
    .dash-advanced .desc { margin-bottom: 8px; }
    .dash-advanced .dash-head select { max-width: 100%; }
    .dash .dash-table { font-size: 11px; }
    .dash .dash-table th,.dash .dash-table td { padding: 8px; }
    @media (max-width: 1100px) {
        .dash-main-panels { grid-template-columns: 1fr; }
        .dash-main-panels .dash-summary-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
        .dash-expiry-grid { grid-template-columns: repeat(3,minmax(0,1fr)); }
        .dash-chart-canvas { height: 200px; }
    }
    @media (max-width: 700px) {
        .dash { gap: 10px; padding-bottom: 18px; }
        .dash-hero { align-items: flex-start; padding: 14px; gap: 10px; }
        .dash-hero form { width: 100%; }
        .dash-hero select { width: 100%; }
        .dash-month-filter { display: flex; flex-wrap: wrap; align-items: stretch; padding: 10px; }
        .dash-month-filter-label { flex: 0 0 100%; }
        .dash-month-button { flex: 1 0 calc(16.6% - 6px); }
        .dash-main-panels .dash-summary-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
        .dash-summary-card { padding: 10px; }
        .dash-summary-card .item { overflow-wrap: anywhere; }
        .dash-workflow { grid-template-columns: repeat(2,minmax(0,1fr)); }
        .dash-expiry-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
        .dash-chart-grid { grid-template-columns: 1fr; }
        .dash-chart-card { min-height: 210px; }
        .dash-chart-canvas { height: 190px; }
        .dash-split { grid-template-columns: 1fr; }
        .dash-advanced .dash-head { display: grid; grid-template-columns: 1fr; }
        .dash-advanced .dash-head select { width: 100%; min-width: 0; }
        .dash .dash-table { min-width: 620px; }
    }
    @media (max-width: 420px) {
        .dash-main-panels .dash-summary-grid { grid-template-columns: 1fr; }
        .dash-month-button { flex-basis: calc(25% - 6px); }
        .dash-workflow-card { padding: 9px; }
        .dash-expiry-card .title { min-height: 0; }
        .dash-chart-card { padding: 11px; }
    }
    /* Keep Pareto chart and ranking as distinct cards on larger screens. */
    .dash-advanced { background: transparent; border: 0; padding: 0; box-shadow: none; }
    .dash-advanced > h2, .dash-advanced > .desc { margin-left: 2px; }
    .dash-advanced > .dash-split { grid-template-columns: minmax(0, 1.45fr) minmax(280px, .95fr); gap: 12px; margin-top: 10px !important; }
    .dash-advanced > .dash-split > section { min-width: 0; padding: 15px; background: #fff; border: 1px solid #dfe7e3; border-radius: 9px; }
    .dash-advanced > .dash-split > section > .dash-head { margin-bottom: 8px; }
    .dash-advanced > .dash-split > section > h2 { font-size: 14px; }
    .dash-advanced .chart-box { height: clamp(250px, 28vw, 340px); }
    .dash-advanced .top-item { margin-top: 12px; }
    @media (max-width: 900px) { .dash-advanced > .dash-split { grid-template-columns: 1fr; } .dash-advanced .chart-box { height: 280px; } }
    @media (max-width: 600px) { .dash-advanced > .dash-split > section { padding: 12px; } .dash-advanced .chart-box { height: 240px; } }
    /* Tighter inspection cards with content-sized rows. */
    .dash-main-panels .dash-summary-grid { align-content: start; grid-auto-rows: max-content; gap: 8px; }
    .dash-main-panels > .dash-panel { align-self: start; }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-summary-card { padding: 9px 11px; }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-summary-card .title { margin-bottom: 3px; line-height: 1.25; }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-summary-card .big { font-size: 23px; line-height: 1.05; }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-summary-card .status-summary-counts { margin-top: 5px !important; gap: 4px; }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-summary-card .status-summary-counts span { padding: 3px 5px; line-height: 1.25; }
    .dash-main-panels > .dash-panel:nth-child(2) > .desc { margin-top: 6px !important; }
    /* Compact content inside ecosystem cards; preserve outer card dimensions. */
    .dash-main-panels > .dash-panel:first-child .dash-summary-card { justify-content: flex-start; }
    .dash-main-panels > .dash-panel:first-child .dash-summary-card .title { margin-bottom: 2px; }
    .dash-main-panels > .dash-panel:first-child .dash-summary-card .big { font-size: 21px; line-height: 1.05; }
    .dash-main-panels > .dash-panel:first-child .dash-summary-card .desc { margin: 2px 0 4px; line-height: 1.25; }
    .dash-main-panels > .dash-panel:first-child .dash-summary-card .items { padding-top: 2px; }
    .dash-main-panels > .dash-panel:first-child .dash-summary-card .item { padding: 3px 0; line-height: 1.2; }
    .dash-main-panels > .dash-panel:first-child .dash-summary-card .item span,
    .dash-main-panels > .dash-panel:first-child .dash-summary-card .item b { font-size: 9px; }
    /* Match the inspection panel height to the ecosystem panel beside it. */
    .dash-main-panels { align-items: stretch; }
    .dash-main-panels > .dash-panel { height: 100%; }
    .dash-main-panels > .dash-panel:nth-child(2) { display: flex; flex-direction: column; }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-summary-grid { flex: 1; align-content: stretch; grid-auto-rows: 1fr; }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-summary-card { min-height: 0; }
    @media (max-width: 1100px) { .dash-main-panels { align-items: start; } .dash-main-panels > .dash-panel { height: auto; } }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-result-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); align-content:start; align-items:start; grid-auto-rows:max-content; gap:9px; flex:1; }
    .dash-result-card { min-width:0; padding:12px; border:1px solid #dbe5ec; border-radius:8px; background:#fff; }
    .dash-result-heading { display:flex; align-items:center; justify-content:space-between; gap:6px; }
    .dash-result-heading h3 { margin:0; font-size:12px; line-height:1.3; font-weight:700; color:#20313c; }
    .dash-result-heading span { flex:none; padding:3px 8px; border-radius:12px; background:#f1f5f4; color:#74838a; font-size:10px; }
    .dash-result-filters { display:flex; flex-wrap:wrap; gap:5px; margin:9px 0; }
    .dash-result-filters span { border:1px solid #dce5e1; border-radius:5px; padding:5px 8px; color:#53666e; font-size:10px; line-height:1.2; }
    .dash-result-filters span.selected { border-color:#b9d0f4; background:#e9f2ff; color:#1d5eb2; font-weight:600; }
    .dash-result-total { display:flex; align-items:baseline; justify-content:space-between; padding:5px 0 8px; border-bottom:1px solid #edf1ef; }
    .dash-result-total small { font-size:10px; color:#74838a; }
    .dash-result-total strong { font-size:24px; line-height:1; color:#183b56; }
    .dash-result-status { display:grid; grid-template-columns:1fr 1fr; gap:8px; padding-top:8px; }
    .dash-result-status span { display:flex; align-items:center; justify-content:space-between; gap:6px; padding:7px 9px; border-radius:5px; font-size:10px; color:#74838a; background:#f4f8f6; }
    .dash-result-status span b { font-size:12px; color:#22996e; }
    .dash-result-status .ng { background:#fff3f2; }
    .dash-result-status .ng b { color:#d9655c; }
    .dash-result-period { display:grid; gap:4px; margin-top:8px; font-size:10px; color:#667981; }
    .dash-result-period span { display:flex; justify-content:space-between; gap:5px; }
    .dash-result-period b { white-space:nowrap; color:#263e4b; }
    @media(max-width:700px) { .dash-main-panels > .dash-panel:nth-child(2) .dash-result-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } .dash-result-card { padding:10px; } .dash-result-heading h3 { font-size:11px; } }
    @media(max-width:420px) { .dash-main-panels > .dash-panel:nth-child(2) .dash-result-grid { grid-template-columns:1fr; } }
    .dash-result-filters button { border:1px solid #dce5e1; border-radius:5px; padding:5px 8px; background:#fff; color:#53666e; font:inherit; font-size:10px; line-height:1.2; cursor:pointer; }
    .dash-result-filters button.selected { border-color:#b9d0f4; background:#e9f2ff; color:#1d5eb2; font-weight:600; }
    .dash-result-status.belum-row { padding-top:5px; }
    .dash-result-status.belum-row span { background:#f1f5f4; }
    .dash-result-status.belum-row b { color:#53666e; }
    /* Refined typography and compact Pareto controls. */
    .dash-section-heading h2,.dash-panel h2 { font-size:13px; }
    .dash-section-heading p,.dash-panel .desc { font-size:10px; }
    .dash-advanced > h2 { font-size:13px; }
    .dash-advanced .dash-head select { font-size:12px; padding:7px 32px 7px 10px; min-width:0; margin-left:auto; }
    .dash-advanced > .dash-split > section { padding:13px; }
    .dash-advanced > .dash-split > section > h2 { font-size:12px; }
    .dash-advanced .chart-box { height:clamp(225px,25vw,300px); }
    .dash-advanced .top-row { font-size:11px; }
    .dash-advanced .top-item { margin-top:10px; }
    .pareto-colors { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
    .pareto-colors label { display:flex; align-items:center; gap:5px; color:#64748b; font-size:10px; font-weight:600; white-space:nowrap; }
    .pareto-colors input { width:26px; height:24px; padding:2px; border:1px solid #dbe3eb; border-radius:5px; background:#fff; cursor:pointer; }
    @media(max-width:700px) { .dash-advanced .dash-head select { width:100%; } .pareto-colors { margin-top:2px; } .dash-advanced .chart-box { height:230px; } }
    .pareto-color-reset { border:1px solid #dbe3eb; border-radius:5px; padding:4px 8px; background:#fff; color:#475569; font:inherit; font-size:10px; cursor:pointer; }
    .pareto-color-reset:hover { background:#f8fafc; border-color:#94a3b8; }
    .pareto-title-edit { border:1px solid #dbe3eb; border-radius:5px; padding:5px 8px; background:#fff; color:#1d4ed8; font:inherit; font-size:10px; cursor:pointer; }
    /* Let calibration and verification result cards size to their contents. */
    .dash-main-panels { align-items:start; }
    .dash-main-panels > .dash-panel { height:auto; }
    .dash-main-panels > .dash-panel:nth-child(2) { display:block; }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-result-grid { flex:none; align-content:start; align-items:start; grid-auto-rows:max-content; }
    .dash-result-card { align-self:start; }
    /* Preserve panel/card dimensions while tightening content spacing inside cards. */
    .dash-main-panels { align-items:stretch; }
    .dash-main-panels > .dash-panel { height:100%; }
    .dash-main-panels > .dash-panel:nth-child(2) { display:flex; flex-direction:column; }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-result-grid { flex:1; align-content:stretch; align-items:stretch; grid-auto-rows:1fr; }
    .dash-result-card { padding:9px 11px; }
    .dash-result-heading h3 { line-height:1.2; }
    .dash-result-filters { margin:5px 0; gap:4px; }
    .dash-result-filters button,.dash-result-filters span { padding:4px 7px; line-height:1.15; }
    .dash-result-total { padding:2px 0 5px; }
    .dash-result-total strong { font-size:22px; }
    .dash-result-status { gap:5px; padding-top:5px; }
    .dash-result-status span { padding:5px 7px; line-height:1.2; }
    .dash-result-status span b { font-size:11px; }
    .dash-result-status.belum-row { padding-top:4px; }
    .dash-result-period { gap:3px; margin-top:5px; line-height:1.25; }
    .dash-main-panels > .dash-panel:nth-child(2) > .desc { margin-top:5px !important; }
    @media(max-width:1100px) { .dash-main-panels { align-items:start; } .dash-main-panels > .dash-panel { height:auto; } .dash-main-panels > .dash-panel:nth-child(2) { display:block; } .dash-main-panels > .dash-panel:nth-child(2) .dash-result-grid { display:grid; grid-auto-rows:max-content; } }
    /* Remove leftover panel whitespace; retain the ecosystem card size. */
    .dash-main-panels { align-items:start; }
    .dash-main-panels > .dash-panel { height:auto; }
    .dash-main-panels > .dash-panel:first-child .dash-summary-grid { align-content:start; align-items:stretch; grid-auto-rows:max-content; }
    .dash-main-panels > .dash-panel:first-child .dash-summary-card { min-height:138px; }
    .dash-main-panels > .dash-panel:nth-child(2) { display:block; }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-result-grid { flex:none; align-content:start; align-items:stretch; grid-auto-rows:max-content; }
    @media(max-width:1100px) { .dash-main-panels > .dash-panel:first-child .dash-summary-card { min-height:130px; } }
    /* Keep the two dashboard panels aligned and let their inner cards fill evenly. */
    .dash-main-panels { align-items:stretch; }
    .dash-main-panels > .dash-panel { display:flex; flex-direction:column; align-self:stretch; height:auto; }
    .dash-main-panels > .dash-panel:first-child .dash-summary-grid { flex:1; min-height:0; align-content:stretch; grid-template-rows:repeat(2,minmax(0,1fr)); grid-auto-rows:1fr; }
    .dash-main-panels > .dash-panel:first-child .dash-summary-card { min-height:0; height:100%; }
    .dash-main-panels > .dash-panel:nth-child(2) .dash-result-grid { flex:1; align-content:stretch; align-items:stretch; grid-auto-rows:1fr; }
    .dash-main-panels > .dash-panel:nth-child(2) > .desc { margin-top:auto !important; padding-top:8px; }
    @media(max-width:1100px) {
        .dash-main-panels { align-items:stretch; }
        .dash-main-panels > .dash-panel { height:auto; }
        .dash-main-panels > .dash-panel:first-child .dash-summary-grid,
        .dash-main-panels > .dash-panel:nth-child(2) .dash-result-grid { flex:none; grid-auto-rows:max-content; }
    }
</style>

<div class="dash">

    {{-- HEADER --}}
    <div class="dash-hero">
        <div>
            <small>Quality Control</small>
            <h1 id="dashboard-welcome">Welcome, selamat pagi{{ auth()->user()?->name ? ', ' . auth()->user()->name : '' }}</h1>
            <p id="dashboard-wib-clock" aria-live="off" style="font-weight:600;color:#2563eb;"></p>
            <p>Ringkasan pemeriksaan, batas waktu jadwal, dan kualitas data tahun {{ $tahun }}.</p>
        </div>
        <form method="GET" action="{{ route('dashboard') }}">
            @if($bulan)<input type="hidden" name="bulan" value="{{ $bulan }}">@endif
            <label for="tahunSelect" style="display:none">Tahun laporan</label>
            <select id="tahunSelect" name="tahun" onchange="this.form.submit()">
                @for($y = date('Y'); $y >= date('Y') - 12; $y--)
                    <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </form>
    </div>

    <script>
        (() => {
            const welcome = document.getElementById('dashboard-welcome');
            const clock = document.getElementById('dashboard-wib-clock');
            if (!welcome || !clock) return;

            const name = @js(auth()->user()?->name);
            const formatter = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hourCycle: 'h23',
            });

            const updateWibClock = () => {
                const parts = formatter.formatToParts(new Date());
                const hour = Number(parts.find((part) => part.type === 'hour')?.value ?? 0);
                const greeting = hour < 11 ? 'selamat pagi' : hour < 15 ? 'selamat siang' : hour < 18 ? 'selamat sore' : 'selamat malam';
                welcome.textContent = 'Welcome, ' + greeting + (name ? ', ' + name : '');
                clock.textContent = formatter.format(new Date()) + ' WIB';
            };

            updateWibClock();
            window.setInterval(updateWibClock, 1000);
        })();
    </script>

    @php($namaBulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'])
    <nav class="dash-month-filter" aria-label="Filter bulan Dashboard">
        <span class="dash-month-filter-label">Tampilkan bulan</span>
        <a class="dash-month-button {{ !$bulan ? 'active' : '' }}" href="{{ route('dashboard', ['tahun' => $tahun]) }}" @if(!$bulan) aria-current="page" @endif>Semua</a>
        @foreach(array_slice($namaBulan, 1, null, true) as $nomorBulan => $labelBulan)
            <a class="dash-month-button {{ $bulan === $nomorBulan ? 'active' : '' }}" href="{{ route('dashboard', ['tahun' => $tahun, 'bulan' => $nomorBulan]) }}" @if($bulan === $nomorBulan) aria-current="page" @endif>{{ $labelBulan }}</a>
        @endforeach
    </nav>

    <div class="dash-main-panels">
        <section class="dash-panel">
            <div class="dash-head"><div><h2>Kalibrasi &amp; Verifikasi</h2><p class="desc">Jumlah sesuai periode pilihan.</p></div></div>
            <div class="dash-summary-grid">
                <article class="dash-summary-card" style="--card-color:#2475a5"><div class="title">Kalibrasi internal</div><div class="big">{{ number_format($ringkasan['kalibrasi']['total'], 0, ',', '.') }}</div><div class="desc">alat · rincian perusahaan</div><div class="items">@forelse($ringkasan['kalibrasi']['perusahaan'] as $perusahaan)<div class="item"><span>{{ $perusahaan['nama'] }}</span><b>{{ number_format($perusahaan['nilai'], 0, ',', '.') }}</b></div>@empty<div class="item"><span>Belum ada data</span><b>0</b></div>@endforelse</div></article>
                <article class="dash-summary-card" style="--card-color:#2475a5"><div class="title">Kalibrasi eksternal</div><div class="big">{{ number_format($kelompok_pemeriksaan['eksternal']['total'], 0, ',', '.') }}</div><div class="desc">alat</div><div class="items">@foreach($kelompok_pemeriksaan['eksternal']['rincian'] as $label => $jumlah)<div class="item"><span>{{ $label }}</span><b>{{ number_format($jumlah, 0, ',', '.') }}</b></div>@endforeach</div></article>
                <article class="dash-summary-card" style="--card-color:#2475a5"><div class="title">Verifikasi reguler</div><div class="big">{{ number_format(array_sum(array_column($ringkasan['verifikasi']['jadwal'], 'nilai')), 0, ',', '.') }}</div><div class="desc">jadwal</div><div class="items">@foreach($ringkasan['verifikasi']['jadwal'] as $item)<div class="item"><span>{{ $item['nama'] }}</span><b>{{ number_format($item['nilai'], 0, ',', '.') }}</b></div>@endforeach</div></article>
                <article class="dash-summary-card" style="--card-color:#2475a5"><div class="title">Verifikasi stock QA</div><div class="big">{{ number_format($kelompok_pemeriksaan['stock_qa']['total'], 0, ',', '.') }}</div><div class="desc">jadwal</div><div class="items"><div class="item"><span>Periode terpilih</span><b>{{ number_format($kelompok_pemeriksaan['stock_qa']['total'], 0, ',', '.') }}</b></div></div></article>
            </div>
        </section>
        <section class="dash-panel">
            <div class="dash-head"><div><h2>Hasil pemeriksaan</h2><p class="desc">Total, OK, dan NG per kelompok.</p></div></div>
            <div class="dash-result-grid">
                @foreach($resultCards as $card)
                    @php($judul = $card['judul'])
                    @php($firstRekap = count($card['filters']) ? reset($card['filters']) : ['total' => 0, 'ok' => 0, 'ng' => 0, 'belum' => 0])
                    <article class="dash-result-card" data-result-card>
                        <div class="dash-result-heading"><h3>{{ $judul }}</h3><span>{{ $card['unit'] }}</span></div>
                        @if(in_array($judul, ['Verifikasi stock QA', 'Kalibrasi internal'], true))
                            <div class="dash-result-filters"><span class="selected">{{ array_key_first($card['filters']) ?: 'Semua' }}</span></div>
                        @else
                            <div class="dash-result-filters">
                                @foreach($card['filters'] as $filterLabel => $filterRekap)
                                    <button type="button" class="{{ $loop->first ? 'selected' : '' }}" data-rekap="{{ json_encode($filterRekap) }}">{{ $filterLabel }}</button>
                                @endforeach
                            </div>
                        @endif
                        <div class="dash-result-total"><small>Total</small><strong data-total>{{ number_format($firstRekap['total'],0,',','.') }}</strong></div>
                        <div class="dash-result-status"><span class="ok">OK <b data-ok>{{ number_format($firstRekap['ok'],0,',','.') }}</b></span><span class="ng">NG <b data-ng>{{ number_format($firstRekap['ng'],0,',','.') }}</b></span></div>
                        <div class="dash-result-status belum-row"><span>Belum ada hasil <b data-belum>{{ number_format($firstRekap['belum'],0,',','.') }}</b></span></div>
                    </article>
                @endforeach
            </div>            <p class="desc" style="margin-top:8px">Angka dihitung dari data pemeriksaan aplikasi sesuai tahun dan bulan terpilih.</p>
        </section>
    </div>

    <div class="dash-kpi-grid" aria-label="Ringkasan utama Dashboard">
        <article class="dash-kpi-card" style="--kpi-color:#2563eb">
            <span>Jadwal Verifikasi</span>
            <strong>{{ number_format($dashboard_kpi['jadwal_verifikasi'], 0, ',', '.') }}</strong>
            <small>{{ $bulan ? 'Batas waktu ' . $bulanLabel . ' ' . $tahun : 'Batas waktu sepanjang ' . $tahun }}</small>
        </article>
        <article class="dash-kpi-card" style="--kpi-color:#059669">
            <span>Jadwal Kalibrasi</span>
            <strong>{{ number_format($dashboard_kpi['jadwal_kalibrasi'], 0, ',', '.') }}</strong>
            <small>{{ $bulan ? 'Batas waktu ' . $bulanLabel . ' ' . $tahun : 'Batas waktu sepanjang ' . $tahun }}</small>
            <button type="button" class="dash-kpi-detail-toggle" id="kalibrasiDetailToggle" aria-expanded="false" aria-controls="kalibrasiDetail">Lihat rincian jadwal</button>
        </article>
        <article class="dash-kpi-card" style="--kpi-color:#e11d48">
            <span>Mendekati Batas Waktu</span>
            <strong>{{ number_format($dashboard_kpi['jatuh_tempo'], 0, ',', '.') }}</strong>
            <small>{{ $bulan ? 'Dalam pengingat pada ' . $bulanLabel . ' ' . $tahun : 'Dalam batas pengingat tahun ' . $tahun }}</small>
        </article>
        <article class="dash-kpi-card" style="--kpi-color:#7c3aed">
            <span>Data NG · {{ $bulan ? $bulanLabel : 'Semua bulan' }}</span>
            <strong>{{ number_format($dashboard_kpi['ng'], 0, ',', '.') }}</strong>
            <small>Baris List Up NG</small>
        </article>
    </div>

    <section class="dash-panel calibration-detail" id="kalibrasiDetail" hidden>
        <div class="dash-head">
            <div>
                <h2>Rincian jadwal kalibrasi</h2>
                <p class="desc">Daftar tanggal kalibrasi berikutnya untuk {{ $bulan ? $bulanLabel . ' ' . $tahun : 'tahun ' . $tahun }}.</p>
            </div>
            <button type="button" class="link" id="kalibrasiDetailClose" style="background:none; border:0; cursor:pointer;">Tutup</button>
        </div>
        <div class="calibration-detail-filters">
            <label>Perusahaan
                <select id="kalibrasiFilterPerusahaan">
                    <option value="">Semua perusahaan</option>
                    @foreach($jadwal_kalibrasi_perusahaan as $perusahaan)
                        <option value="{{ mb_strtolower($perusahaan) }}">{{ $perusahaan }}</option>
                    @endforeach
                </select>
            </label>
            <label>Jenis kalibrasi
                <select id="kalibrasiFilterJenis">
                    <option value="">Semua jenis</option>
                    @foreach($jadwal_kalibrasi_jenis as $jenis)
                        <option value="{{ mb_strtolower($jenis) }}">{{ $jenis }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="calibration-detail-table-wrap">
            <table class="dash-table">
                <thead><tr><th>Tanggal</th><th>Jenis</th><th>Perusahaan</th><th>Nama alat</th><th>Shop</th><th>Periode</th></tr></thead>
                <tbody id="kalibrasiDetailRows">
                    @forelse($jadwal_kalibrasi_daftar as $item)
                        <tr data-company="{{ mb_strtolower($item['perusahaan']) }}" data-type="{{ mb_strtolower($item['jenis']) }}">
                            <td>{{ $item['tanggal'] }}</td><td>{{ $item['jenis'] }}</td><td>{{ $item['perusahaan'] }}</td>
                            <td>{{ $item['alat'] }}</td><td>{{ $item['shop'] }}</td><td>{{ $item['periode'] ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr class="calibration-empty"><td colspan="6" class="empty">Tidak ada jadwal kalibrasi untuk filter ini.</td></tr>
                    @endforelse
                    @if(count($jadwal_kalibrasi_daftar))
                        <tr class="calibration-empty" hidden><td colspan="6" class="empty">Tidak ada jadwal yang cocok dengan filter.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>

    {{-- JUMLAH ALAT MELEWATI BATAS WAKTU (klik kartu untuk melihat daftarnya) --}}
    <div class="dash-section-heading">
        <h2>Jadwal yang perlu diperiksa</h2>
        <p>{{ $bulan ? 'Data ' . $bulanLabel . ' ' . $tahun . '. Pilih kartu untuk melihat daftar alat yang terlambat.' : 'Data sepanjang ' . $tahun . '. Pilih kartu untuk melihat daftar alat yang terlambat.' }}</p>
    </div>
    <div class="dash-expiry-grid">
        <button type="button" class="dash-expiry-card" data-expired="eksternal_small_tool">
            <span class="title">Small Tool Eksternal Melewati Batas Waktu</span>
            <span class="num">{{ number_format($expired['eksternal_small_tool'], 0, ',', '.') }}</span>
            <span class="desc">Tanggal kalibrasi berikutnya sudah lewat dan belum diisi</span>
        </button>

        <button type="button" class="dash-expiry-card" data-expired="eksternal_mesin">
            <span class="title">Machine Alat Ukur Eksternal Melewati Batas Waktu</span>
            <span class="num">{{ number_format($expired['eksternal_mesin'], 0, ',', '.') }}</span>
            <span class="desc">Tanggal kalibrasi berikutnya sudah lewat dan belum diisi</span>
        </button>

        <button type="button" class="dash-expiry-card" data-expired="eksternal_master">
            <span class="title">Master Kalibrator Melewati Batas Waktu</span>
            <span class="num">{{ number_format($expired['eksternal_master'], 0, ',', '.') }}</span>
            <span class="desc">Tanggal kalibrasi berikutnya sudah lewat dan belum diisi</span>
        </button>

        <button type="button" class="dash-expiry-card" data-expired="kalibrasi_internal_hamatetsu">
            <span class="title">Kalibrasi Internal HAMATETSU Melewati Batas Waktu</span>
            <span class="num">{{ number_format($expired['kalibrasi_internal_hamatetsu'], 0, ',', '.') }}</span>
            <span class="desc">Tanggal kalibrasi berikutnya sudah lewat dan belum diisi</span>
        </button>

        <button type="button" class="dash-expiry-card" data-expired="kalibrasi_internal_nissho">
            <span class="title">Kalibrasi Internal NISSHO GIKEN Melewati Batas Waktu</span>
            <span class="num">{{ number_format($expired['kalibrasi_internal_nissho'], 0, ',', '.') }}</span>
            <span class="desc">Tanggal kalibrasi berikutnya sudah lewat dan belum diisi</span>
        </button>
    </div>

    {{-- DAFTAR ITEM EXPIRED (tampil setelah kartu diklik) --}}
    <section class="dash-panel" id="expiredPanel" hidden>
        <div class="dash-head">
            <div>
                <h2 id="expiredJudul">Daftar Melewati Batas Waktu</h2>
                <p class="desc" id="expiredDeskripsi"></p>
            </div>
            <button type="button" class="link" id="expiredTutup" style="background:none; border:0; cursor:pointer;">Tutup</button>
        </div>
        <div id="expiredIsi" style="overflow-x:auto; margin-top:12px;"></div>
    </section>

    <div class="dash-section-heading">
        <h2>Analisis kualitas</h2>
        <p>Pantau perubahan NG, hasil pemeriksaan.</p>
    </div>
    <div class="dash-chart-grid">
        <article class="dash-chart-card">
            <div class="dash-chart-heading">
                <div><h3 id="dashboardNgMonthlyTitle">{{ $bulan ? 'Data NG ' . $bulanLabel : 'Tren NG per bulan' }}</h3>
                    <p>{{ $bulan ? 'Jumlah baris List Up NG pada ' . $bulanLabel . ' ' . $tahun . '.' : 'Jumlah baris List Up NG setiap bulan pada ' . $tahun . '.' }}</p></div>
                <div class="dash-chart-tools"><label>Warna <input type="color" id="dashboardNgMonthlyColor" value="#4f81bd" aria-label="Warna grafik tren NG"></label><button type="button" class="dash-chart-edit" data-title="dashboardNgMonthlyTitle">Ubah judul</button></div>
            </div>
            @if(array_sum($dashboard_charts['ng_bulanan']['values']) > 0)
                <div class="dash-chart-canvas"><canvas id="dashboardNgMonthly"></canvas></div>
            @else
                <div class="dash-chart-empty">{{ $bulan ? 'Belum ada data List Up NG pada ' . $bulanLabel . ' ' . $tahun . '.' : 'Belum ada data List Up NG pada tahun ' . $tahun . '.' }}</div>
            @endif
        </article>
        <article class="dash-chart-card">
            <div class="dash-chart-heading">
                <div><h3 id="dashboardInspectionTitle">Hasil pemeriksaan</h3>
                    <p>Perbandingan OK, NG, dan belum diisi pada tiap jenis pemeriksaan.</p></div>
                <div class="dash-chart-tools"><label>OK <input type="color" id="dashboardInspectionOkColor" value="#22a06b" aria-label="Warna OK"></label><label>NG <input type="color" id="dashboardInspectionNgColor" value="#e5484d" aria-label="Warna NG"></label><label>Belum <input type="color" id="dashboardInspectionEmptyColor" value="#cbd5e1" aria-label="Warna belum diisi"></label><button type="button" class="dash-chart-edit" data-title="dashboardInspectionTitle">Ubah judul</button></div>
            </div>
            @if(array_sum($dashboard_charts['status_pemeriksaan']['ok']) + array_sum($dashboard_charts['status_pemeriksaan']['ng']) + array_sum($dashboard_charts['status_pemeriksaan']['belum']) > 0)
                <div class="dash-chart-canvas"><canvas id="dashboardInspectionStatus"></canvas></div>
            @else
                <div class="dash-chart-empty">{{ $bulan ? 'Belum ada hasil pemeriksaan pada ' . $bulanLabel . ' ' . $tahun . '.' : 'Belum ada hasil pemeriksaan pada tahun ' . $tahun . '.' }}</div>
            @endif
        </article>

    </div>

    <section class="dash-panel dash-advanced">
        <h2>Analisis Pareto lanjutan</h2>
        <p class="desc">Pilih kategori untuk melihat grafik Pareto dan lima penyumbang terbesar.</p>
        <div class="dash-split" style="margin-top:14px;">
            <section>
                <div class="dash-head">
                    <div>
                        <h2 id="paretoJudul">Grafik</h2>
                        <p class="desc" id="paretoDeskripsi"></p>
                    </div>
                    <button type="button" id="paretoJudulEdit" class="pareto-title-edit">Ubah judul</button>
                    <div class="pareto-colors" aria-label="Atur warna grafik">
                        <label>Batang <input type="color" id="paretoBarColor" value="#0070f2" aria-label="Warna batang grafik"></label>
                        <label>Garis <input type="color" id="paretoLineColor" value="#dc2626" aria-label="Warna garis grafik"></label>
                        <button type="button" id="paretoColorReset" class="pareto-color-reset">Reset warna</button>
                    </div>
                    <select id="paretoPilih" aria-label="Pilih data grafik">
                        @foreach($pareto as $key => $p)
                            <option value="{{ $key }}" {{ $key === $defaultPareto ? 'selected' : '' }}>{{ $p['judul'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="legend">
                    <span><i id="paretoBarLegend" style="background:#0070f2"></i>Jumlah</span>
                    <span><i id="paretoLineLegend" style="background:#dc2626"></i>Persentase kumulatif</span>
                    <span style="margin-left:auto">Total: <b id="paretoTotal">0</b></span>
                </div>

                <div class="chart-box">
                    <canvas id="paretoChart"></canvas>
                    <p id="paretoKosong" class="chart-empty">Belum ada data untuk grafik ini.</p>
                </div>
            </section>

            <section>
                <h2>Penyumbang terbesar</h2>
                <p class="desc">Lima teratas dari grafik yang dipilih, beserta persentasenya.</p>
                <div id="paretoTop"></div>
            </section>
        </div>
    </section>

    {{-- PERLU TINDAKAN --}}
    <section class="dash-panel">
        <div class="dash-head">
            <div>
                <h2>Perlu tindakan hari ini</h2>
                <p class="desc">{{ $bulan ? 'Jadwal paling mendesak pada ' . $bulanLabel . ' ' . $tahun : 'Jadwal paling mendesak dari semua bulan tahun ' . $tahun }}.</p>
            </div>
            <a href="{{ route('notifikasi.index') }}" class="link">Lihat semua di halaman Notification</a>
        </div>

        @if(count($tindakan))
            <div style="overflow-x:auto; margin-top:12px;">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th style="width:22%">Jenis</th>
                            <th style="width:30%">Nama alat</th>
                            <th style="width:18%">Batas waktu</th>
                            <th style="width:18%">Keterangan</th>
                            <th style="width:12%; text-align:right"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tindakan as $r)
                            <tr>
                                <td>{{ $r['jenis'] }}</td>
                                <td>
                                    <span class="nama">{{ $r['nama'] }}</span>
                                    @if($r['detail'])<span class="sub">{{ $r['detail'] }}</span>@endif
                                </td>
                                <td>{{ $r['jatuh_tempo'] }}</td>
                                <td>
                                    <span class="pill {{ $r['sisa'] < 0 ? 'pill-rose' : 'pill-amber' }}">{{ $r['keterangan'] }}</span>
                                </td>
                                <td style="text-align:right">
                                    <a class="link" href="{{ route('notifikasi.index') }}">Buka</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="empty">Tidak ada yang perlu ditindaklanjuti hari ini.</p>
        @endif
    </section>

    {{-- AKTIVITAS (admin) --}}
    @if($isAdmin)
        <section class="dash-panel">
            <h2>Aktivitas data terakhir</h2>
            <p class="desc">Perubahan data terbaru. Login dan logout tidak ditampilkan.</p>
            @if(count($aktivitas))
                <ul class="act" style="margin-top:10px;">
                    @foreach($aktivitas as $a)
                        <li>
                            <span>
                                <b>{{ $a['user'] }}</b>
                                {{ strtolower($a['aksi']) }} {{ $a['jenis'] }}
                                <span style="color:#64748b">· {{ $a['keterangan'] }}</span>
                            </span>
                            <span class="waktu">{{ $a['waktu'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="empty">Belum ada aktivitas data.</p>
            @endif
        </section>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const DASHBOARD_CHARTS = @json($dashboard_charts);
    const chartText = '#475569';
    const chartGrid = '#e2e8f0';
    const dashboardValueLabels = {
        id: 'dashboardValueLabels',
        afterDatasetsDraw(chart) {
            // Pareto owns its own bar and cumulative-percent labels below.
            if (chart.canvas?.id === 'paretoChart') return;
            const context = chart.ctx;
            context.save();
            context.font = '600 10px system-ui, sans-serif';
            context.textAlign = 'center';
            context.textBaseline = 'middle';

            chart.data.datasets.forEach((dataset, datasetIndex) => {
                const meta = chart.getDatasetMeta(datasetIndex);
                if (meta.hidden || !chart.isDatasetVisible(datasetIndex)) return;

                meta.data.forEach((element, index) => {
                    const rawValue = Number(dataset.data[index] ?? 0);
                    if (!rawValue || !Number.isFinite(rawValue)) return;
                    const value = Math.round(rawValue).toLocaleString('id-ID');

                    if (chart.config.type === 'doughnut' || chart.config.type === 'pie') {
                        const arc = element.getProps(['x', 'y', 'startAngle', 'endAngle', 'innerRadius', 'outerRadius'], true);
                        const angle = (arc.startAngle + arc.endAngle) / 2;
                        const radius = (arc.innerRadius + arc.outerRadius) / 2;
                        const span = Math.abs(arc.endAngle - arc.startAngle);
                        if (span < 0.16) return;
                        context.fillStyle = '#ffffff';
                        context.fillText(value, arc.x + Math.cos(angle) * radius, arc.y + Math.sin(angle) * radius);
                        return;
                    }

                    if (dataset.type === 'line') {
                        context.fillStyle = '#9a3412';
                        context.fillText(`${Math.round(rawValue)}%`, element.x, element.y - 11);
                    } else if (chart.options.indexAxis === 'y') {
                        const segmentWidth = Number(element.width || 0);
                        const labelWidth = context.measureText(value).width;
                        const isEmptySegment = dataset.label === 'Belum diisi';
                        if (segmentWidth >= labelWidth + 10) {
                            context.fillStyle = isEmptySegment ? '#334155' : '#ffffff';
                            context.textBaseline = 'middle';
                            context.fillText(value, element.x, element.y);
                        } else {
                            context.fillStyle = dataset.label === 'NG' ? '#b4232c' : '#334155';
                            context.textAlign = 'center';
                            context.textBaseline = 'bottom';
                            context.fillText(value, element.x, element.y - 9);
                        }
                    } else {
                        context.fillStyle = chartText;
                        context.textBaseline = 'bottom';
                        context.fillText(value, element.x, Math.max(chart.chartArea.top + 13, element.y - 8));
                    }
                });
            });
            context.restore();
        }
    };
    Chart.register(dashboardValueLabels);

    const dashboardNgMonthlyColor = document.getElementById('dashboardNgMonthlyColor');
    const dashboardInspectionColorInputs = [
        document.getElementById('dashboardInspectionOkColor'),
        document.getElementById('dashboardInspectionNgColor'),
        document.getElementById('dashboardInspectionEmptyColor'),
    ];
    const dashboardNgMonthlySavedColor = localStorage.getItem('qcDashboardNgMonthlyColor');
    if (dashboardNgMonthlySavedColor) dashboardNgMonthlyColor.value = dashboardNgMonthlySavedColor;
    const dashboardInspectionSavedColors = JSON.parse(localStorage.getItem('qcDashboardInspectionColors') || 'null');
    if (Array.isArray(dashboardInspectionSavedColors)) dashboardInspectionColorInputs.forEach((input, index) => { if (dashboardInspectionSavedColors[index]) input.value = dashboardInspectionSavedColors[index]; });
    ['dashboardNgMonthlyTitle', 'dashboardInspectionTitle'].forEach(id => {
        const savedTitle = localStorage.getItem(`qcDashboardTitle:${id}`);
        if (savedTitle) document.getElementById(id).textContent = savedTitle;
    });

    const dashboardNgMonthlyCanvas = document.getElementById('dashboardNgMonthly');
    const dashboardNgMonthlyChart = dashboardNgMonthlyCanvas ? new Chart(dashboardNgMonthlyCanvas, {
        type: 'bar',
        data: {
            labels: DASHBOARD_CHARTS.ng_bulanan.labels,
            datasets: [{ label: 'Jumlah NG', data: DASHBOARD_CHARTS.ng_bulanan.values, backgroundColor: dashboardNgMonthlyColor.value, borderRadius: 5, maxBarThickness: 38 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: context => ` ${context.parsed.y} data` } } },
            scales: {
                x: { grid: { display: false }, ticks: { color: chartText } },
                y: { beginAtZero: true, grace: '12%', ticks: { precision: 0, color: chartText }, grid: { color: chartGrid } }
            }
        }
    }) : null;

    const dashboardInspectionCanvas = document.getElementById('dashboardInspectionStatus');
    const dashboardInspectionStatusChart = dashboardInspectionCanvas ? new Chart(dashboardInspectionCanvas, {
        type: 'bar',
        data: {
            labels: DASHBOARD_CHARTS.status_pemeriksaan.labels,
            datasets: [
                { label: 'OK', data: DASHBOARD_CHARTS.status_pemeriksaan.ok, backgroundColor: dashboardInspectionColorInputs[0].value, borderRadius: 3 },
                { label: 'NG', data: DASHBOARD_CHARTS.status_pemeriksaan.ng, backgroundColor: dashboardInspectionColorInputs[1].value, borderRadius: 3 },
                { label: 'Belum diisi', data: DASHBOARD_CHARTS.status_pemeriksaan.belum, backgroundColor: dashboardInspectionColorInputs[2].value, borderRadius: 3 }
            ]
        },
        options: {
            indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, color: chartText } } },
            scales: {
                x: { beginAtZero: true, stacked: true, ticks: { precision: 0, color: chartText }, grid: { color: chartGrid } },
                y: { stacked: true, ticks: { color: chartText }, grid: { display: false } }
            }
        }
    }) : null;

    dashboardNgMonthlyColor.addEventListener('input', () => {
        localStorage.setItem('qcDashboardNgMonthlyColor', dashboardNgMonthlyColor.value);
        if (dashboardNgMonthlyChart) { dashboardNgMonthlyChart.data.datasets[0].backgroundColor = dashboardNgMonthlyColor.value; dashboardNgMonthlyChart.update(); }
    });
    dashboardInspectionColorInputs.forEach((input, index) => input.addEventListener('input', () => {
        localStorage.setItem('qcDashboardInspectionColors', JSON.stringify(dashboardInspectionColorInputs.map(color => color.value)));
        if (dashboardInspectionStatusChart) { dashboardInspectionStatusChart.data.datasets[index].backgroundColor = input.value; dashboardInspectionStatusChart.update(); }
    }));
    document.querySelectorAll('.dash-chart-edit').forEach(button => button.addEventListener('click', () => {
        const title = document.getElementById(button.dataset.title);
        const updated = window.prompt('Masukkan judul grafik:', title.textContent);
        if (updated === null || !updated.trim()) return;
        title.textContent = updated.trim();
        localStorage.setItem(`qcDashboardTitle:${button.dataset.title}`, updated.trim());
    }));

    if (document.getElementById('dashboardNgDivision')) new Chart(document.getElementById('dashboardNgDivision'), {
        type: 'doughnut',
        data: {
            labels: DASHBOARD_CHARTS.ng_divisi.labels,
            datasets: [{
                label: 'Data NG', data: DASHBOARD_CHARTS.ng_divisi.values,
                backgroundColor: ['#70c1ff', '#ffb86b', '#7ed6a5', '#b99af5', '#72d2d0', '#ff8f9c', '#b4dc70', '#d6a4ea', '#f4dc68', '#7eb5ee', '#f29a72', '#aab6c4'],
                borderColor: '#ffffff', borderWidth: 2, hoverOffset: 5
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        boxWidth: 10, padding: 10, color: chartText,
                        generateLabels(chart) {
                            const values = chart.data.datasets[0].data;
                            return chart.data.labels.map((label, index) => ({
                                text: `${label}: ${Number(values[index] || 0).toLocaleString('id-ID')}`,
                                fillStyle: chart.data.datasets[0].backgroundColor[index % chart.data.datasets[0].backgroundColor.length],
                                strokeStyle: '#ffffff', lineWidth: 2, index
                            }));
                        }
                    }
                },
                tooltip: { callbacks: { label: context => ` ${context.label}: ${context.parsed} data` } }
            }
        }
    });

    const PARETO = @json($pareto);
    const barColorInput = document.getElementById('paretoBarColor');
    const lineColorInput = document.getElementById('paretoLineColor');
    const barLegend = document.getElementById('paretoBarLegend');
    const lineLegend = document.getElementById('paretoLineLegend');
    const savedBarColor = localStorage.getItem('qcDashboardParetoBarColor');
    const savedLineColor = localStorage.getItem('qcDashboardParetoLineColor');
    if (savedBarColor) barColorInput.value = savedBarColor;
    if (savedLineColor) lineColorInput.value = savedLineColor;
    barLegend.style.backgroundColor = barColorInput.value;
    lineLegend.style.backgroundColor = lineColorInput.value;
    const pilih = document.getElementById('paretoPilih');
    let grafik = null;

    function tampilkan(kunci) {
        const d = PARETO[kunci];
        const judulTersimpan = localStorage.getItem(`qcDashboardParetoTitle:${kunci}`);
        document.getElementById('paretoJudul').textContent = judulTersimpan || d.judul;
        document.getElementById('paretoDeskripsi').textContent = d.deskripsi;
        document.getElementById('paretoTotal').textContent = Number(d.total).toLocaleString('id-ID');

        // Penyumbang terbesar
        const daftar = document.getElementById('paretoTop');
        daftar.innerHTML = '';
        if (!d.labels.length) {
            daftar.innerHTML = '<p class="empty">Belum ada data.</p>';
        }
        d.labels.slice(0, 5).forEach((label, i) => {
            const persen = d.total ? Math.round(d.values[i] / d.total * 1000) / 10 : 0;
            daftar.insertAdjacentHTML('beforeend', `
                <div class="top-item">
                    <div class="top-row"><span>${i + 1}. ${label}</span><span>${d.values[i]} · ${persen}%</span></div>
                    <div class="bar-track"><div class="bar-fill" style="width:${Math.min(persen, 100)}%"></div></div>
                </div>`);
        });

        // Grafik Pareto
        const kosong = document.getElementById('paretoKosong');
        const kanvas = document.getElementById('paretoChart');
        if (grafik) grafik.destroy();

        if (!d.labels.length) {
            kanvas.style.visibility = 'hidden';
            kosong.style.display = 'flex';
            return;
        }
        kanvas.style.visibility = 'visible';
        kosong.style.display = 'none';

        const paretoLabels = {
            id: 'paretoLabels',
            afterDatasetsDraw(chart) {
                const context = chart.ctx;
                const barDataset = chart.data.datasets.findIndex(dataset => dataset.type === 'bar');
                const lineDataset = chart.data.datasets.findIndex(dataset => dataset.type === 'line');
                if (barDataset < 0 || lineDataset < 0) return;
                const barMeta = chart.getDatasetMeta(barDataset);
                const lineMeta = chart.getDatasetMeta(lineDataset);
                context.save();
                context.font = '600 10px Inter, ui-sans-serif, system-ui, sans-serif';
                context.fillStyle = '#334155';
                context.textAlign = 'center';
                context.textBaseline = 'bottom';
                barMeta.data.forEach((bar, index) => {
                    const value = chart.data.datasets[barDataset].data[index];
                    if (Number(value) <= 0) return;
                    const label = Number(value).toLocaleString('id-ID');
                    context.fillStyle = '#334155';
                    context.textBaseline = 'bottom';
                    context.fillText(label, bar.x, bar.y - 6);
                });
                context.fillStyle = lineColorInput.value;
                context.font = '600 10px Inter, ui-sans-serif, system-ui, sans-serif';
                context.textBaseline = 'bottom';
                lineMeta.data.forEach((point, index) => {
                    const value = chart.data.datasets[lineDataset].data[index];
                    if (value === null || value === undefined) return;
                    const labelY = Math.max(chart.chartArea.top + 15, point.y - 9);
                    const label = Math.round(Number(value)) + '%';
                    const width = context.measureText(label).width;
                    context.fillStyle = '#fff';
                    context.fillRect(point.x - width / 2 - 2, labelY - 11, width + 4, 12);
                    context.fillStyle = lineColorInput.value;
                    context.fillText(label, point.x, labelY);
                });
                context.restore();
            },
        };

        grafik = new Chart(kanvas, {
            plugins: [paretoLabels],
            data: {
                labels: d.labels,
                datasets: [
                    { type: 'bar', label: 'Fitur', data: d.values, backgroundColor: barColorInput.value, hoverBackgroundColor: barColorInput.value, borderRadius: 0, maxBarThickness: 30, yAxisID: 'y', datalabels: { display: false } },
                    { type: 'line', label: '% dari Total', data: d.kumulatif, borderColor: lineColorInput.value, backgroundColor: lineColorInput.value, borderWidth: 2, pointRadius: 3, pointHoverRadius: 5, pointBackgroundColor: lineColorInput.value, pointBorderColor: '#fff', pointBorderWidth: 1.5, tension: 0, yAxisID: 'y1', datalabels: { display: false } }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                interaction: { mode: 'index', intersect: false },
                layout: { padding: { top: 24, right: 12, left: 8 } },
                plugins: {
                    legend: { display: false },
                    datalabels: { display: false },
                    tooltip: { callbacks: { label: ctx => ctx.dataset.yAxisID === 'y1' ? ` ${ctx.parsed.y}%` : ` ${ctx.parsed.y}` } }
                },
                scales: {
                    x: { ticks: { autoSkip: false, maxRotation: 0, minRotation: 0 }, grid: { display: false } },
                    y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Fitur' }, ticks: { precision: 0 }, grid: { color: '#e5e7eb' } },
                    y1: { beginAtZero: true, max: 115, position: 'right', title: { display: true, text: '% dari Total' }, grid: { drawOnChartArea: false }, ticks: { stepSize: 20, callback: v => v <= 100 ? v + '%' : '' } }
                }
            }
        });
    }

    document.getElementById('paretoColorReset').addEventListener('click', () => {
        barColorInput.value = '#0070f2';
        lineColorInput.value = '#dc2626';
        barLegend.style.backgroundColor = barColorInput.value;
        lineLegend.style.backgroundColor = lineColorInput.value;
        localStorage.removeItem('qcDashboardParetoBarColor');
        localStorage.removeItem('qcDashboardParetoLineColor');
        tampilkan(pilih.value);
    });
    [barColorInput, lineColorInput].forEach(input => input.addEventListener('input', () => {
        localStorage.setItem(input.id === 'paretoBarColor' ? 'qcDashboardParetoBarColor' : 'qcDashboardParetoLineColor', input.value);
        (input.id === 'paretoBarColor' ? barLegend : lineLegend).style.backgroundColor = input.value;
        tampilkan(pilih.value);
    }));
    pilih.addEventListener('change', () => tampilkan(pilih.value));
    document.getElementById('paretoJudulEdit').addEventListener('click', () => {
        const judul = document.getElementById('paretoJudul');
        const baru = window.prompt('Masukkan judul grafik:', judul.textContent);
        if (baru === null) return;
        const bersih = baru.trim();
        if (!bersih) return;
        localStorage.setItem(`qcDashboardParetoTitle:${pilih.value}`, bersih);
        judul.textContent = bersih;
    });
    tampilkan(pilih.value);
    document.querySelector('.dash-advanced').addEventListener('toggle', event => {
        if (event.currentTarget.open && grafik) grafik.resize();
    });
</script>

<script>
    const EXPIRED = @json($expired_daftar);
    const EXPIRED_INFO = {
        eksternal_small_tool: { judul: 'Small Tool Eksternal Melewati Batas Waktu', deskripsi: 'Small tool pada kalibrasi eksternal (List Up Small Tool) yang tanggal kalibrasi berikutnya sudah terlewati dan belum diisi.' },
        eksternal_mesin: { judul: 'Machine Alat Ukur Eksternal Melewati Batas Waktu', deskripsi: 'Mesin dan alat ukur pada kalibrasi eksternal (List Up Machine) yang tanggal kalibrasi berikutnya sudah terlewati dan belum diisi.' },
        eksternal_master: { judul: 'Master Kalibrator Melewati Batas Waktu', deskripsi: 'Master kalibrator pada kalibrasi eksternal (List Up Master Kalibrator) yang tanggal kalibrasi berikutnya sudah terlewati dan belum diisi.' },
        kalibrasi_internal_hamatetsu: { judul: 'Kalibrasi Internal HAMATETSU Melewati Batas Waktu', deskripsi: 'Kalibrasi internal HAMATETSU yang tanggal kalibrasi berikutnya sudah terlewati dan belum diisi.' },
        kalibrasi_internal_nissho: { judul: 'Kalibrasi Internal NISSHO GIKEN Melewati Batas Waktu', deskripsi: 'Kalibrasi internal NISSHO GIKEN yang tanggal kalibrasi berikutnya sudah terlewati dan belum diisi.' },
    };

    const panelExpired = document.getElementById('expiredPanel');
    const isiExpired = document.getElementById('expiredIsi');
    const kartuExpired = document.querySelectorAll('[data-expired]');

    function tampilkanExpired(kunci) {
        const info = EXPIRED_INFO[kunci];
        const daftar = EXPIRED[kunci] || [];

        document.getElementById('expiredJudul').textContent = info.judul + ' (' + daftar.length + ')';
        document.getElementById('expiredDeskripsi').textContent = info.deskripsi;

        isiExpired.innerHTML = '';

        if (!daftar.length) {
            const kosong = document.createElement('p');
            kosong.className = 'empty';
            kosong.textContent = 'Tidak ada item yang melewati batas waktu.';
            isiExpired.appendChild(kosong);
        } else {
            const tabel = document.createElement('table');
            tabel.className = 'dash-table';

            const thead = document.createElement('thead');
            const trHead = document.createElement('tr');
            ['Jenis', 'Nama alat', 'Detail', 'Batas waktu', 'Kalibrasi terakhir', 'Keterangan'].forEach(judulKolom => {
                const th = document.createElement('th');
                th.textContent = judulKolom;
                trHead.appendChild(th);
            });
            thead.appendChild(trHead);
            tabel.appendChild(thead);

            const tbody = document.createElement('tbody');
            daftar.forEach(r => {
                const tr = document.createElement('tr');

                const tdJenis = document.createElement('td');
                tdJenis.textContent = r.jenis;
                tr.appendChild(tdJenis);

                const tdNama = document.createElement('td');
                const namaSpan = document.createElement('span');
                namaSpan.className = 'nama';
                namaSpan.textContent = r.nama;
                tdNama.appendChild(namaSpan);
                tr.appendChild(tdNama);

                const tdDetail = document.createElement('td');
                tdDetail.textContent = r.detail || '-';
                tr.appendChild(tdDetail);

                const tdJatuhTempo = document.createElement('td');
                tdJatuhTempo.textContent = r.jatuh_tempo;
                tr.appendChild(tdJatuhTempo);

                const tdTerakhir = document.createElement('td');
                tdTerakhir.textContent = r.terakhir;
                tr.appendChild(tdTerakhir);

                const tdKeterangan = document.createElement('td');
                const pill = document.createElement('span');
                pill.className = 'pill pill-rose';
                pill.textContent = r.keterangan;
                tdKeterangan.appendChild(pill);
                tr.appendChild(tdKeterangan);

                tbody.appendChild(tr);
            });
            tabel.appendChild(tbody);
            isiExpired.appendChild(tabel);
        }

        kartuExpired.forEach(k => k.classList.toggle('aktif', k.dataset.expired === kunci));
        panelExpired.hidden = false;
        panelExpired.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function tutupExpired() {
        panelExpired.hidden = true;
        kartuExpired.forEach(k => k.classList.remove('aktif'));
    }

    kartuExpired.forEach(k => k.addEventListener('click', () => tampilkanExpired(k.dataset.expired)));
    document.getElementById('expiredTutup').addEventListener('click', tutupExpired);

    const kalibrasiPanel = document.getElementById('kalibrasiDetail');
    const kalibrasiToggle = document.getElementById('kalibrasiDetailToggle');
    const kalibrasiTutup = document.getElementById('kalibrasiDetailClose');
    const kalibrasiRows = [...document.querySelectorAll('#kalibrasiDetailRows tr[data-company]')];
    const kalibrasiKosong = document.querySelector('#kalibrasiDetailRows .calibration-empty[hidden]');
    const filterPerusahaan = document.getElementById('kalibrasiFilterPerusahaan');
    const filterJenis = document.getElementById('kalibrasiFilterJenis');

    function filterJadwalKalibrasi() {
        const perusahaan = filterPerusahaan.value;
        const jenis = filterJenis.value;
        let terlihat = 0;
        kalibrasiRows.forEach(row => {
            const cocok = (!perusahaan || row.dataset.company === perusahaan) && (!jenis || row.dataset.type === jenis);
            row.hidden = !cocok;
            if (cocok) terlihat++;
        });
        if (kalibrasiKosong) kalibrasiKosong.hidden = terlihat > 0;
    }

    function tutupJadwalKalibrasi() {
        kalibrasiPanel.hidden = true;
        kalibrasiToggle.setAttribute('aria-expanded', 'false');
        kalibrasiToggle.textContent = 'Lihat rincian jadwal';
    }

    kalibrasiToggle.addEventListener('click', () => {
        kalibrasiPanel.hidden = !kalibrasiPanel.hidden;
        kalibrasiToggle.setAttribute('aria-expanded', String(!kalibrasiPanel.hidden));
        kalibrasiToggle.textContent = kalibrasiPanel.hidden ? 'Lihat rincian jadwal' : 'Tutup rincian jadwal';
        if (!kalibrasiPanel.hidden) kalibrasiPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
    kalibrasiTutup.addEventListener('click', tutupJadwalKalibrasi);
    filterPerusahaan.addEventListener('change', filterJadwalKalibrasi);
    filterJenis.addEventListener('change', filterJadwalKalibrasi);
</script>
<script>
document.querySelectorAll('[data-result-card]').forEach(card => {
    card.querySelectorAll('.dash-result-filters button').forEach(button => {
        button.addEventListener('click', () => {
            let result;
            try { result = JSON.parse(button.dataset.rekap || '{}'); } catch { return; }
            card.querySelectorAll('.dash-result-filters button').forEach(item => item.classList.toggle('selected', item === button));
            card.querySelector('[data-total]').textContent = Number(result.total || 0).toLocaleString('id-ID');
            card.querySelector('[data-ok]').textContent = Number(result.ok || 0).toLocaleString('id-ID');
            card.querySelector('[data-ng]').textContent = Number(result.ng || 0).toLocaleString('id-ID');
            card.querySelector('[data-belum]').textContent = Number(result.belum || 0).toLocaleString('id-ID');
        });
    });
});
</script>
@endsection

