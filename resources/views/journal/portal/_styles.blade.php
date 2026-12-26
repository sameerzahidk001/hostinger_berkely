<style>
    .jd-shell { max-width: 1180px; margin: 0 auto; padding: 28px 16px 64px; box-sizing: border-box; }
    .jd-shell.jd-shell-wide { max-width: none; width: 100%; padding-left: 24px; padding-right: 24px; }
    @media (min-width: 1200px) {
        .jd-shell.jd-shell-wide { padding-left: 36px; padding-right: 36px; }
    }
    .jd-hero {
        background: linear-gradient(135deg, #000435 0%, #1c2d6b 100%);
        color: #fff;
        border-radius: 20px;
        padding: 28px 26px 24px;
        margin: 0 0 22px;
        box-shadow: 0 16px 36px rgba(0, 4, 53, 0.18);
        border-bottom: 4px solid #c9a227;
    }
    .jd-kicker {
        margin: 0 0 8px;
        color: #f0c36a;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    .jd-hero h1 { margin: 0 0 8px; font-size: 30px; line-height: 1.2; color: #fff; }
    .jd-hero p { margin: 0; color: #dbe4ff; font-size: 15px; }
    .jd-roles { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
    .jd-role {
        display: inline-block;
        background: rgba(255,255,255,0.12);
        color: #fff;
        border: 1px solid rgba(240,195,106,0.45);
        border-radius: 999px;
        padding: 4px 12px;
        font-size: 12px;
    }
    .jd-alert { margin: 0 0 18px; padding: 12px 14px; border-radius: 12px; }
    .jd-alert-ok { background: #ecfdf3; border: 1px solid #bbf7d0; color: #166534; }
    .jd-alert-fail { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    .jd-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 18px;
        box-shadow: 0 12px 28px rgba(0, 4, 53, 0.08);
        padding: 20px;
        margin: 0 0 20px;
        box-sizing: border-box;
    }
    .jd-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 0 0 14px; }
    .jd-card h2, .jd-section-title { margin: 0; color: #000435; font-size: 20px; line-height: 1.25; }
    .jd-link { color: #1c5fb8; font-size: 14px; text-decoration: none; font-weight: 600; }
    .jd-link:hover { text-decoration: underline; }
    .jd-muted { color: #6b7280; font-size: 14px; margin: 0; }
    .jd-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin: 0 0 20px; }
    @media (min-width: 900px) { .jd-stats { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .jd-stat {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        box-shadow: 0 10px 24px rgba(0, 4, 53, 0.07);
        padding: 16px 16px 14px;
        border-top: 4px solid #1c5fb8;
    }
    .jd-stat:nth-child(2) { border-top-color: #c9a227; }
    .jd-stat:nth-child(3) { border-top-color: #0f7a3a; }
    .jd-stat:nth-child(4) { border-top-color: #000435; }
    .jd-stat-num { font-size: 30px; font-weight: 800; color: #000435; line-height: 1; margin: 0 0 6px; }
    .jd-stat-label { color: #4b5563; font-size: 13px; }
    .jd-pipeline { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    @media (min-width: 800px) { .jd-pipeline { grid-template-columns: repeat(6, minmax(0, 1fr)); } }
    .jd-pipe {
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 12px;
        min-height: 86px;
    }
    .jd-pipe-num { font-size: 24px; font-weight: 800; color: #000435; margin: 0 0 4px; }
    .jd-pipe-label { font-size: 12px; color: #4b5563; line-height: 1.35; }
    .jd-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
    @media (min-width: 980px) { .jd-grid { grid-template-columns: 1fr 1fr; } }
    .jd-ms-split { display: grid; grid-template-columns: 1fr; gap: 20px; align-items: start; }
    @media (min-width: 980px) {
        .jd-ms-split { grid-template-columns: minmax(0, 1.45fr) minmax(280px, 0.85fr); }
    }
    .jd-ms-main, .jd-ms-notes { min-width: 0; }
    .jd-ms-notes .jd-card:last-child { margin-bottom: 0; }
    .jd-span-2 { grid-column: 1 / -1; }
    .jd-list { list-style: none; margin: 0; padding: 0; }
    .jd-list li { padding: 12px 0; border-bottom: 1px solid #eef2f7; display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; }
    .jd-list li:last-child { border-bottom: 0; }
    .jd-item-copy { min-width: 0; }
    .jd-item-title { color: #000435; font-weight: 700; text-decoration: none; overflow-wrap: anywhere; }
    .jd-item-title:hover { text-decoration: underline; }
    .jd-item-meta { color: #6b7280; font-size: 12px; margin-top: 4px; }
    .jd-badge {
        display: inline-block;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.4;
    }
    .jd-badge-navy { background: #000435; color: #fff; }
    .jd-badge-blue { background: #e8f0fe; color: #1c5fb8; }
    .jd-badge-gold { background: #fff6dd; color: #8a6a12; }
    .jd-badge-green { background: #e8f8ee; color: #0f7a3a; }
    .jd-badge-amber { background: #fff4e5; color: #b45309; }
    .jd-badge-red { background: #fdecec; color: #b91c1c; }
    .jd-badge-gray { background: #f3f4f6; color: #4b5563; }
    .jd-table-wrap { overflow-x: auto; }
    .jd-table-wrap.jd-table-fit { overflow-x: visible; }
    .jd-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .jd-table th {
        background: #000435;
        color: #fff;
        text-align: left;
        padding: 10px 10px;
        font-weight: 600;
        white-space: nowrap;
    }
    .jd-table td { padding: 10px; border-bottom: 1px solid #eef2f7; vertical-align: top; color: #1f2937; }
    .jd-table-fit .jd-table { table-layout: fixed; }
    .jd-table-fit .jd-table th,
    .jd-table-fit .jd-table td {
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: break-word;
        padding: 8px 7px;
        font-size: 12px;
    }
    .jd-table tr:nth-child(even) td { background: #f8fafc; }
    .jd-btn {
        display: inline-block;
        background: #000435;
        color: #fff !important;
        border: 0;
        border-radius: 10px;
        padding: 9px 16px;
        text-decoration: none;
        font-weight: 700;
        cursor: pointer;
    }
    .jd-btn-gold { background: #c9a227; color: #000435 !important; }
    .jd-btn-sm { padding: 6px 10px; font-size: 12px; border-radius: 8px; }
    .jd-btn-light { background: #fff; color: #000435 !important; border: 1px solid #d1d5db; }
    .jd-btn-danger { background: #fff; color: #b91c1c !important; border: 1px solid #fecaca; }
    .jd-actions { display: flex; flex-wrap: wrap; gap: 10px; margin: 0 0 18px; }
    .jd-meta-grid { display: grid; grid-template-columns: 1fr; gap: 10px; }
    @media (min-width: 720px) { .jd-meta-grid { grid-template-columns: 1fr 1fr; } }
    .jd-meta {
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 12px 14px;
    }
    .jd-meta span { display: block; color: #6b7280; font-size: 12px; margin: 0 0 4px; }
    .jd-meta strong { color: #000435; font-size: 14px; font-weight: 700; }
    .jd-fee-line { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .jd-meta .jd-fee-line,
    .jd-meta strong.jd-fee-line { display: inline-flex; }
    .jd-meta .jd-fee-line .jd-badge { display: inline-block; }
    .jd-timeline { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 18px; }
    .jd-step {
        border-radius: 999px;
        padding: 6px 12px;
        font-size: 12px;
        border: 1px solid #e5e7eb;
        background: #f8fafc;
        color: #6b7280;
    }
    .jd-step.is-done { background: #e8f8ee; border-color: #bbf7d0; color: #166534; }
    .jd-step.is-current { background: #000435; border-color: #000435; color: #fff; }
    .jd-abstract { color: #1f2937; line-height: 1.65; }
    .jd-abstract p { margin: 0 0 10px; }
    .jd-sub-status {
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 14px 16px;
        margin: 0 0 14px;
    }
    .jd-sub-status strong { color: #000435; }
</style>
