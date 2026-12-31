{{--
    Users panel (acl/users-test) desktop styles: list, edit page, assign / edit-company popups.
    Desktop only (>= 768px); mobile keeps mobile-ui.css section 22.
--}}
<style>
    /* Shared bits (safe on both sizes, new elements only) */
    .ut-pill{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:999px;font-size:11.5px;font-weight:600;line-height:1.4;white-space:nowrap}
    .ut-pill i{font-size:11px}
    .ut-pill-on{background:#e8f7ef;color:#1f8a4c}
    .ut-pill-off{background:#f1f3f7;color:#7b8494}
    .ut-pill-info{background:#eef3ff;color:#2f5bd3}
    .ut-pill-warn{background:#fff4e0;color:#b26a00}
    .ut-pill-danger{background:#fdecec;color:#c0392b}
    .ut-sec-title{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:13px;font-weight:700;color:#1e293b;text-transform:uppercase;letter-spacing:.4px;margin-bottom:12px}
    .ut-sec-title i{color:#4a6cf7}
    .ut-sec-hint{font-size:11.5px;font-weight:500;color:#94a3b8;text-transform:none;letter-spacing:0}
    .ut-mini{display:inline-block;padding:2px 8px;margin:2px 4px 2px 0;border-radius:6px;background:#f1f5f9;color:#475569;font-size:11.5px;font-weight:500}
    .ut-mini-plant{background:#f3efff;color:#6941c6}
    .ut-loc{margin-bottom:8px}
    .ut-loc:last-child{margin-bottom:0}
    .ut-loc-name{font-weight:600;color:#1e293b;font-size:13px}
    .ut-loc-name i{color:#4a6cf7;font-size:12px}
    .ut-loc-arrivals{margin-top:3px;padding-left:16px}
    .ut-loc-empty{margin-top:2px;padding-left:16px;font-size:11.5px;color:#94a3b8}
    .ut-plants{margin-top:8px;padding-top:8px;border-top:1px dashed #e2e8f0}
    .ut-plants-label{font-size:12px;font-weight:600;color:#475569;margin-right:6px}
    .ut-company{display:flex;align-items:center;gap:10px}
    .ut-company-ic{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;flex-shrink:0;border-radius:10px;background:#eef3ff;color:#4a6cf7}
    .ut-company-meta{font-size:11.5px;color:#94a3b8}
    .ut-profile{text-align:center}
    .ut-profile-name{font-size:17px;font-weight:700;color:#1e293b}
    .ut-profile-handle{font-size:13px;color:#94a3b8;margin-bottom:10px}
    .ut-profile-tags{display:flex;justify-content:center;flex-wrap:wrap;gap:6px}
    .ut-coa-label{display:block;font-size:10.5px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px}

    /* Mobile (< 768px): same app look as Arrival; layout itself comes from mobile-ui.css (tkf / tkc / mph) */
    @media (max-width: 767.98px) {
        .ut-profile{margin-bottom:16px;padding:16px 12px;border-radius:16px;background:#fff;box-shadow:0 2px 12px rgba(30,20,60,.06)}
        .ut-sec{margin-bottom:14px;padding:14px 14px 4px;border-radius:16px;background:#fff;box-shadow:0 2px 12px rgba(30,20,60,.06)}
        .ut-sec-title{font-size:12px;margin-bottom:10px}
        .ut-sec-hint{width:100%}
        .ut-coa-box .row > [class*="col"]{margin-bottom:6px}
        .ut-head-actions{display:flex;justify-content:flex-end;gap:8px}
        .ut-filter-location, .ut-filter-search{width:100%;margin-bottom:10px !important}
        .ut-company{gap:8px}
        .ut-company-ic{width:32px;height:32px;border-radius:9px}
        .ut-locs{max-height:none}
        .ut-form .clonecard{padding:0}
        .ut-form .arrival-wrapper, .ut-form .plant-wrapper{padding:8px 10px;border:1px dashed #d9dee7;border-radius:10px;background:#fafbfc}
        .ut-form .ut-po{margin-top:14px !important}
        .ut-form .ut-po > div:last-child{border-radius:12px !important;box-shadow:none !important}
        .ut-form .ut-po > div:last-child p{font-size:12.5px !important}
        body.layout-dark .ut-profile, body.layout-dark .ut-sec{background:#1d1e24}
        /* Assigned Companies cards: every cell full card width (no inner gap on the right) */
        body .ut-assigned{margin-left:0 !important;margin-right:0 !important}
        body .ut-assigned > [class*="col"], body .ut-assigned .card-body{padding-left:0 !important;padding-right:0 !important}
        body .ut-assigned .ut-table{display:block !important;width:100% !important;min-width:0 !important;max-width:none !important}
        body .ut-assigned .ut-table > tbody{display:block !important;width:100% !important}
        body .ut-assigned .ut-table > tbody > tr{display:block !important;width:100% !important;box-sizing:border-box}
        body .ut-assigned .ut-table > tbody > tr > td{display:block !important;width:100% !important;max-width:none !important;box-sizing:border-box;padding:12px 16px !important}
        body .ut-assigned .ut-table > tbody > tr > td:first-child{padding-top:16px !important}
        body .ut-assigned .ut-table > tbody > tr > td:last-child{display:flex !important;justify-content:flex-end;padding:8px 12px !important}
        body .ut-assigned .ut-locs{width:100%;min-width:0;max-height:none;padding-right:0}
    }

    @media (min-width: 768px) {
        /* ---------- Page header ---------- */
        .ut-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
        .ut-head-title{display:grid;grid-template-columns:auto 1fr;column-gap:12px;align-items:center}
        .ut-head-title .ut-head-icon{grid-row:span 2}
        .ut-head-title .page-title, .ut-head-title .ut-sub{grid-column:2}
        .ut-head-title .page-title{align-self:end}
        .ut-head-title .ut-sub{align-self:start}
        .ut-head-icon{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,#4a6cf7,#6f8bff);color:#fff;font-size:20px;box-shadow:0 6px 14px rgba(74,108,247,.25)}
        .ut-sub{color:#8a94a6;font-size:13px;margin-top:2px}
        .ut-head-actions{display:flex;gap:8px}
        .ut-btn{border-radius:8px;padding:8px 16px;font-weight:600}

        /* ---------- Cards / toolbar ---------- */
        .ut-card{border:0;border-radius:14px;box-shadow:0 2px 12px rgba(30,41,59,.06);overflow:hidden}
        .ut-list-page .ut-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
        .ut-toolbar{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:12px}
        .ut-toolbar-title{margin:0 0 8px;font-weight:600;color:#1e293b}
        .ut-filters{display:flex;align-items:flex-end;gap:10px}
        .ut-filters .form-label{font-size:12px;font-weight:600;color:#64748b;margin-bottom:4px}
        .ut-filter-location{width:220px}
        .ut-filter-search{width:300px}
        .ut-filters .select2-container .select2-selection--single{height:38px;border-radius:8px;border-color:#d9dee7}
        .ut-filters .select2-container .select2-selection--single .select2-selection__rendered{line-height:36px}
        .ut-filters .select2-container .select2-selection--single .select2-selection__arrow{height:36px}
        .ut-search{display:flex;align-items:stretch;height:38px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
        .ut-search:focus-within{border-color:#4a6cf7}
        .ut-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
        .ut-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;height:36px;padding-left:10px !important;flex:1;min-width:0;margin:0}
        .ut-list-page #filteredData{padding:0}

        /* ---------- Tables ---------- */
        .ut-table{margin:0}
        .ut-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;border-top:0;border-bottom:1px solid #eef0f4;padding:12px 16px;white-space:nowrap}
        .ut-table tbody td{padding:14px 16px;vertical-align:middle;border-top:1px solid #f1f3f7;color:#334155}
        .ut-table tbody tr:hover{background:#fafbff}
        .ut-user{display:flex;align-items:center;gap:10px;min-width:170px}
        .ut-avatar{display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;flex-shrink:0;border-radius:50%;background:linear-gradient(135deg,#e0e7ff,#c7d2fe);color:#3730a3;font-weight:700;font-size:13px}
        .ut-user-name{font-weight:600;color:#1e293b}
        .ut-user-handle{font-size:12px;color:#94a3b8}
        .ut-muted-strong{color:#475569;font-weight:500}
        .ut-chips{display:flex;flex-wrap:wrap;gap:4px;max-width:240px}
        .ut-chip{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:6px;font-size:11.5px;font-weight:600;line-height:1.4}
        .ut-chip i{font-size:11px}
        .ut-chip-role{background:#e8f7ef;color:#1f8a4c}
        .ut-chip-company{background:#fdf0f2;color:#c2185b}
        .ut-locs{max-height:150px;overflow-y:auto;min-width:200px;padding-right:4px}
        .ut-locs-wide{max-height:180px}
        .ut-coa code{font-size:12px;color:#4a6cf7;background:#eef3ff;padding:2px 6px;border-radius:5px}
        .ut-coa-name{margin-top:3px;font-size:11.5px;color:#94a3b8}
        .ut-actions{display:inline-flex;align-items:center;gap:6px}
        .ut-act{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;cursor:pointer;transition:all .15s;font-size:14px}
        .ut-act-info{background:#e6f6f9;color:#17a2b8 !important}
        .ut-act-info:hover{background:#17a2b8;color:#fff !important}
        .ut-act-primary{background:#eef3ff;color:#4a6cf7 !important}
        .ut-act-primary:hover{background:#4a6cf7;color:#fff !important}
        .ut-act-danger{background:#fdecec;color:#e74c3c !important}
        .ut-act-danger:hover{background:#e74c3c;color:#fff !important}

        /* ---------- Edit page ---------- */
        .ut-edit-head{align-items:flex-end}
        .ut-crumb{font-size:12.5px;color:#94a3b8;margin-bottom:4px}
        .ut-crumb a{color:#4a6cf7}
        .ut-crumb i{font-size:11px;margin:0 2px}
        .ut-edit .page-title small{margin-left:6px;font-size:60%}
        .ut-edit .card.p-4{padding:24px !important}
        .ut-edit .card-header:empty{display:none}
        .ut-profile{height:100%;padding:24px 16px;border-radius:14px;background:linear-gradient(180deg,#f5f7ff 0%,#fff 70%);border:1px solid #eef0f4}
        .ut-profile .avatar-upload{margin:0 auto 14px}
        .ut-profile-name{font-size:18px;font-weight:700;color:#1e293b}
        .ut-profile-handle{font-size:13px;color:#94a3b8;margin-bottom:12px}
        .ut-profile-tags{display:flex;justify-content:center;flex-wrap:wrap;gap:6px}
        .ut-profile-stats{display:flex;margin-top:18px;border-top:1px solid #eef0f4;padding-top:14px}
        .ut-profile-stats > div{flex:1;display:flex;flex-direction:column}
        .ut-profile-stats > div + div{border-left:1px solid #eef0f4}
        .ut-stat-val{font-size:16px;font-weight:700;color:#1e293b}
        .ut-stat-label{font-size:11px;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px}
        .ut-sec{padding:18px 20px 6px;margin-bottom:16px;border:1px solid #eef0f4;border-radius:12px;background:#fff}
        .ut-sec .form-group label{font-size:12.5px;font-weight:600;color:#475569}
        .ut-sec .form-control{border-radius:8px}
        .ut-coa-box{border:1px solid #e2e8f0 !important;border-radius:10px;background:#f8fafc !important}
        .ut-coa-label{display:block;font-size:10.5px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px}
        .ut-coa-box code{font-size:12.5px;color:#4a6cf7;background:#eef3ff;padding:2px 6px;border-radius:5px}
        .ut-edit .bottom-button-bar .col-12{display:flex;justify-content:flex-end;gap:8px}
        .ut-assigned h4{display:flex;align-items:center;gap:8px;font-weight:700;color:#1e293b}
        .ut-count{display:inline-flex;align-items:center;justify-content:center;min-width:26px;height:22px;padding:0 8px;border-radius:999px;background:#eef3ff;color:#4a6cf7;font-size:12px;font-weight:700}
        .ut-assigned .ut-table td:first-child{width:28%}
        .ut-assigned .ut-table td:last-child{width:150px}

        /* ---------- Assign / Edit Company popups ---------- */
        .ut-form #card-container{padding:0 !important}
        .ut-form .clonecard{padding:18px 18px 8px;border:1px solid #eef0f4 !important;border-radius:12px;background:#fff}
        .ut-form .clonecard > .row > [class*="col-"] > label{font-size:12.5px;font-weight:600;color:#475569;margin-bottom:5px}
        .ut-form .arrival-wrapper, .ut-form .plant-wrapper{padding:10px 12px;border:1px dashed #d9dee7;border-radius:8px;background:#fafbfc}
        .ut-form .single-arrival label{font-size:12px;color:#64748b}
        .ut-form .perm_form-mar{margin-top:18px}
        .ut-form .perm_permissions-header{margin-bottom:10px}
        .ut-form .perm_form-label{font-size:13px;font-weight:700;color:#1e293b;text-transform:uppercase;letter-spacing:.4px}
        .ut-form .perm_btn-action{border-radius:8px}
        .ut-form .perm_permissions-search .form-control{border-radius:8px;height:38px}
        .ut-form .perm_permissions-tree{max-height:420px;overflow-y:auto;padding-right:4px}
        .ut-form .ut-po{margin-top:18px !important;padding:14px 16px;border:1px solid #eef0f4;border-radius:12px;background:#fff}
        .ut-form .ut-po > div:last-child{border-radius:10px !important;box-shadow:none !important;border-left-width:4px !important}
        .ut-form .form-group label{font-size:12.5px;font-weight:600;color:#475569}
        .ut-form .form-control{border-radius:8px}
        .ut-form .avatar-upload{margin:0 auto 10px}
        .ut-form .bottom-button-bar .col-12{display:flex;justify-content:flex-end;gap:8px}
        .ut-form .bottom-button-bar .btn{border-radius:8px;min-width:110px;font-weight:600}
    }

    /* Dark layout */
    body.layout-dark .ut-sec, body.layout-dark .ut-profile, body.layout-dark .ut-form .clonecard, body.layout-dark .ut-form .ut-po{background:var(--dk-surface, #1d1e24);border-color:var(--dk-line, #30323c) !important}
    body.layout-dark .ut-user-name, body.layout-dark .ut-loc-name, body.layout-dark .ut-profile-name, body.layout-dark .ut-sec-title, body.layout-dark .ut-stat-val{color:#e5e7eb}
    body.layout-dark .ut-muted-strong{color:#cbd0dc}
    /* Labels are dark grey in day mode: light here, on the edit page and in the popups */
    body.layout-dark .ut-form .clonecard > .row > [class*="col-"] > label, body.layout-dark .ut-form .single-arrival label, body.layout-dark .ut-form .single-plant label, body.layout-dark .ut-form .ut-po label, body.layout-dark .ut-form .form-group label, body.layout-dark .ut-sec .form-group label, body.layout-dark .ut-plants-label{color:#cbd0dc}
    body.layout-dark .ut-form .perm_form-label, body.layout-dark .ut-assigned h4{color:#e5e7eb}
    body.layout-dark .ut-form .arrival-wrapper, body.layout-dark .ut-form .plant-wrapper{background:rgba(255,255,255,.04);border-color:var(--dk-line, #30323c)}
    body.layout-dark .ut-form .text-muted{color:#a9b0c0 !important}
    body.layout-dark .ut-coa-box{background:rgba(255,255,255,.04) !important;border-color:var(--dk-line, #30323c) !important}
    /* "Important Information" note: its light colours are inline / utility classes, so !important */
    body.layout-dark .ut-form .ut-po > div:last-child{background:rgba(23,162,184,.14) !important}
    body.layout-dark .ut-form .ut-po > div:last-child p{color:#d5dbe6 !important}
    body.layout-dark .ut-form .ut-po > div:last-child h6{color:#5fd0e3 !important}
</style>
