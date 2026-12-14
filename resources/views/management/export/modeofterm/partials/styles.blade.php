{{-- Mode Of Terms: list + popups. Layout styles desktop only (>= 768px); mobile uses mobile-ui.css (mph / tkc / sheet). --}}
<style>
    .mot-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600;white-space:nowrap}
    .mot-dot{width:7px;height:7px;border-radius:50%;background:currentColor}
    .mot-pill-on{background:#e8f7ef;color:#1f8a4c}
    .mot-pill-off{background:#f1f3f7;color:#7b8494}
    .mot-form-title{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700;color:#1e293b;text-transform:uppercase;letter-spacing:.4px;margin-bottom:14px}
    .mot-form-title i{color:#4a6cf7}
    .mot-form label{font-size:12.5px;font-weight:600;color:#475569}
    .mot-form .form-control{border-radius:8px}
    .mot-view{border:1px solid #eef0f4;border-radius:12px;overflow:hidden}
    .mot-view-row{display:flex;gap:12px;padding:12px 16px;border-bottom:1px solid #f1f3f7}
    .mot-view-row:last-child{border-bottom:0}
    .mot-view-label{flex:0 0 120px;font-size:12px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px;padding-top:2px}
    .mot-view-val{flex:1;color:#1e293b;white-space:pre-line;word-break:break-word}

    @media (min-width: 768px) {
        .mot-head{margin-bottom:18px}
        .mot-head-title{display:grid;grid-template-columns:auto 1fr;column-gap:12px;align-items:center}
        .mot-head-title .mot-head-icon{grid-row:span 2}
        .mot-head-title .page-title, .mot-head-title .mot-sub{grid-column:2}
        .mot-head-title .page-title{align-self:end}
        .mot-head-title .mot-sub{align-self:start}
        .mot-head-icon{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,#4a6cf7,#6f8bff);color:#fff;font-size:20px;box-shadow:0 6px 14px rgba(74,108,247,.25)}
        .mot-sub{color:#8a94a6;font-size:13px;margin-top:2px}
        .mot-btn{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}

        .mot-card{border:0;border-radius:14px;box-shadow:0 2px 12px rgba(30,41,59,.06);overflow:hidden}
        .mot-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
        .mot-toolbar{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:12px}
        .mot-toolbar-title{margin:0 0 8px;font-weight:600;color:#1e293b}
        .mot-filters{display:flex;align-items:flex-end;gap:10px}
        .mot-filters .form-label{font-size:12px;font-weight:600;color:#64748b;margin-bottom:4px}
        .mot-filter-status{width:160px}
        .mot-filter-status .form-control{height:38px;border-radius:8px}
        .mot-filter-search{width:300px}
        .mot-search{display:flex;align-items:stretch;height:38px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
        .mot-search:focus-within{border-color:#4a6cf7}
        .mot-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
        .mot-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;height:36px;padding-left:10px !important;flex:1;min-width:0;margin:0}
        .mot-card #filteredData{padding:0}

        .mot-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;border-top:0;border-bottom:1px solid #eef0f4;padding:12px 16px;white-space:nowrap}
        .mot-table tbody td{padding:14px 16px;vertical-align:middle;border-top:1px solid #f1f3f7;color:#334155}
        .mot-table tbody tr:hover{background:#fafbff}
        .mot-no{color:#94a3b8;font-weight:600}
        .mot-name{display:flex;align-items:center;gap:10px;font-weight:600;color:#1e293b}
        .mot-name-ic{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;flex-shrink:0;border-radius:10px;background:#eef3ff;color:#4a6cf7}
        .mot-desc{color:#64748b;max-width:420px}
        .mot-actions{display:inline-flex;align-items:center;gap:6px}
        .mot-act{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;cursor:pointer;transition:all .15s;font-size:14px}
        .mot-act-info{background:#e6f6f9;color:#17a2b8 !important}
        .mot-act-info:hover{background:#17a2b8;color:#fff !important}
        .mot-act-primary{background:#eef3ff;color:#4a6cf7 !important}
        .mot-act-primary:hover{background:#4a6cf7;color:#fff !important}
        .mot-act-danger{background:#fdecec;color:#e74c3c !important}
        .mot-act-danger:hover{background:#e74c3c;color:#fff !important}

        .mot-form .bottom-button-bar .col-12{display:flex;justify-content:flex-end;gap:8px}
        .mot-form .bottom-button-bar .btn{border-radius:8px;min-width:110px;font-weight:600}
    }

    @media (max-width: 767.98px) {
        .mot-filter-status, .mot-filter-search{width:100%;margin-bottom:10px !important}
        .mot-view-row{flex-direction:column;gap:4px}
        .mot-view-label{flex:none}
    }

    body.layout-dark .mot-name, body.layout-dark .mot-view-val, body.layout-dark .mot-form-title{color:#e5e7eb}
    body.layout-dark .mot-view{border-color:#30323c}
</style>
