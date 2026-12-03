{{-- Output Analysis form styles (scoped to .poa-page). Narrow drawer / mobile layout uses a container query. --}}
<style>
    .poa-page { container: poa / inline-size; padding: 0 2px; color: #334155; }

    /* Cards */
    .poa-page .poa-card { margin-bottom: 16px; padding: 16px; background: #fff; border: 1px solid #e6ebf2; border-radius: 12px; box-shadow: 0 1px 2px rgba(16, 24, 40, .04); }
    .poa-page .poa-card-head { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #eef2f7; }
    .poa-page .poa-card-icon { width: 34px; height: 34px; border-radius: 9px; background: #eef4ff; color: #3466c2; font-size: 15px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .poa-page .poa-card-icon.is-purple { background: #f3e8ff; color: #7c3aed; }
    .poa-page .poa-card-icon.is-green { background: #dcfce7; color: #15803d; }
    .poa-page .poa-card-title { font-size: 15px; font-weight: 700; color: #1e293b; line-height: 1.3; }
    .poa-page .poa-card-sub { margin-top: 2px; font-size: 12px; color: #8492a6; }

    /* Header fields */
    .poa-page .poa-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px 16px; align-items: end; }
    .poa-page .poa-span-2 { grid-column: span 2; }
    .poa-page .poa-field { min-width: 0; }
    .poa-page .poa-field > label, .poa-page .poa-choice-label, .poa-page .poa-tile-label {
        font-size: 10.5px; font-weight: 600; color: #7b8794; text-transform: uppercase; letter-spacing: .4px;
    }
    .poa-page .poa-field > label { display: block; margin: 0 0 6px; }
    .poa-page .poa-field .form-control { border-radius: 8px; border-color: #dbe2ea; }
    .poa-page .poa-field input.form-control, .poa-page .poa-field select.form-control { height: 40px; }
    .poa-page .poa-field input[readonly] { background: #f8fafc; }
    .poa-page .poa-field .select2-container .select2-selection--single { height: 40px; border-radius: 8px; border-color: #dbe2ea; }
    .poa-page .poa-field .select2-container .select2-selection--single .select2-selection__rendered { line-height: 38px; padding-left: 12px; }
    .poa-page .poa-field .select2-container .select2-selection--single .select2-selection__arrow { height: 38px; }

    .poa-page .oa-select-request { display: flex; align-items: center; gap: 8px; min-height: 40px; padding: 8px 14px; border: 1px dashed #9db8e8; border-radius: 8px; background: #eef4ff; color: #2f5fb3; font-size: 13px; }

    /* Request summary tiles */
    .poa-page .poa-request { margin-top: 16px; }
    .poa-page .poa-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; }
    .poa-page .poa-tile { display: flex; align-items: center; gap: 10px; min-width: 0; padding: 10px 12px; border: 1px solid #e6ebf2; border-radius: 10px; background: #f8fafc; }
    .poa-page .poa-tile-icon { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 14px; }
    .poa-page .poa-tile-icon.is-blue { background: #eef4ff; color: #3466c2; }
    .poa-page .poa-tile-icon.is-green { background: #dcfce7; color: #15803d; }
    .poa-page .poa-tile-icon.is-cyan { background: #e0f7fa; color: #0e7490; }
    .poa-page .poa-tile-icon.is-amber { background: #fef3c7; color: #b45309; }
    .poa-page .poa-tile-body { min-width: 0; }
    .poa-page .poa-tile-value { font-size: 13.5px; font-weight: 700; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .poa-page .poa-tile-value:empty::before { content: '-'; color: #94a3b8; font-weight: 400; }

    /* QC alert remarks */
    .poa-page .poa-alert { display: flex; gap: 10px; margin-top: 12px; padding: 12px 14px; border: 1px solid #fde68a; border-left: 4px solid #f59e0b; border-radius: 10px; background: #fffbeb; }
    .poa-page .poa-alert-icon { color: #d97706; font-size: 16px; line-height: 1.3; }
    .poa-page .poa-alert-title { font-weight: 700; color: #92400e; }
    .poa-page .poa-alert-text { margin: 3px 0; color: #78350f; white-space: pre-line; }
    .poa-page .poa-alert-by { color: #a16207; }

    /* Milling & stitching: choice chips */
    .poa-page .poa-choice-groups { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 16px 20px; }
    .poa-page .poa-choice-label { margin-bottom: 8px; }
    .poa-page .poa-choices { display: flex; flex-wrap: wrap; gap: 8px; }
    .poa-page .poa-choice { position: relative; margin: 0; cursor: pointer; user-select: none; }
    .poa-page .poa-choice input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .poa-page .poa-choice span { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border: 1px solid #dbe2ea; border-radius: 999px; background: #fff; color: #475569; font-size: 13px; font-weight: 600; transition: all .15s; }
    .poa-page .poa-choice span i { display: none; font-size: 13px; }
    .poa-page .poa-choice:hover span { border-color: #9db8e8; color: #1e293b; }
    .poa-page .poa-choice input:checked + span { border-color: #3466c2; background: #eef4ff; color: #1f4fa3; box-shadow: 0 0 0 3px rgba(52, 102, 194, .12); }
    .poa-page .poa-choice input:checked + span i { display: inline-block; }
    .poa-page .poa-choice input:focus-visible + span { outline: 2px solid #3466c2; outline-offset: 2px; }

    /* QC checklist */
    .poa-page .poa-legend { display: flex; gap: 14px; margin-left: auto; font-size: 12px; color: #64748b; }
    .poa-page .poa-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .poa-page .poa-legend i { width: 12px; height: 12px; border-radius: 3px; display: inline-block; }
    .poa-page .poa-legend i.is-ok { background: #d4edda; border: 1px solid #28a745; }
    .poa-page .poa-legend i.is-warn { background: #fff3cd; border: 1px solid #ffc107; }

    .poa-page .qc-checklist-container { overflow: hidden; border: 1px solid #e6ebf2; border-radius: 10px; }
    .poa-page .qc-checklist-container .form-group.row { display: flex; align-items: center; margin: 0; padding: 10px 14px; border-bottom: 1px solid #eef2f7; background: #fff; }
    .poa-page .qc-checklist-container .form-group.row:last-child { border-bottom: 0; }
    .poa-page .qc-checklist-container .form-group.qc-slab-row:hover { background: #f8fafc; }
    .poa-page .qc-checklist-container .form-group.qc-spec-heading { padding: 9px 14px; background: #f8fafc; color: #7b8794; font-size: 10.5px; font-weight: 600; letter-spacing: .4px; border-bottom: 1px solid #e6ebf2; }
    .poa-page .qc-checklist-container label.label-control { margin: 0; padding: 0 8px 0 15px; font-size: 13px; font-weight: 600; color: #1e293b; text-transform: none; letter-spacing: 0; }
    .poa-page .qc-checklist-container .form-control { height: 38px; border-radius: 8px; border-color: #dbe2ea; }
    .poa-page .qc-checklist-container .input-group .form-control { border-top-right-radius: 0; border-bottom-right-radius: 0; }
    .poa-page .qc-checklist-container .input-group-text { min-width: 46px; justify-content: center; border-color: #dbe2ea; border-radius: 0 8px 8px 0; background: #f1f5f9; color: #64748b; font-weight: 600; }
    .poa-page .qc-checklist-container .job-order-spec { background: #eef4ff; border-color: #dbe6fb; color: #1f3f7a; font-weight: 600; }
    .poa-page .qc-checklist-container input.qc-result-ok { border-color: #28a745; }
    .poa-page .qc-checklist-container input.qc-result-warn { border-color: #ffc107; }
    .poa-page .qc-checklist-container .alert { margin: 12px !important; }

    .poa-page .poa-card textarea.form-control { border-radius: 8px; border-color: #dbe2ea; }

    /* Narrow drawer / mobile */
    @container poa (max-width: 860px) {
        .poa-page .poa-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .poa-page .poa-choice-groups { grid-template-columns: 1fr 1fr; }
        .poa-page .poa-choice-group.is-wide { grid-column: 1 / -1; }
    }
    @container poa (max-width: 620px) {
        .poa-page .qc-checklist-container .form-group.qc-spec-heading { display: none; }
        .poa-page .qc-checklist-container .form-group.qc-slab-row { flex-wrap: wrap; row-gap: 8px; }
        .poa-page .qc-checklist-container .qc-slab-row > [class*="col-"] { flex: 0 0 100%; max-width: 100%; padding-left: 0; padding-right: 0; }
        .poa-page .qc-checklist-container .qc-slab-row > div.col-md-3 { flex: 0 0 40%; max-width: 40%; padding-right: 8px; }
        .poa-page .qc-checklist-container .qc-slab-row > div.col-md-3 + .col-md-6 { flex: 0 0 60%; max-width: 60%; }
        .poa-page .qc-checklist-container label.label-control { padding: 0; }
    }
    @container poa (max-width: 520px) {
        .poa-page .poa-grid, .poa-page .poa-choice-groups { grid-template-columns: 1fr; }
        .poa-page .poa-span-2 { grid-column: auto; }
        .poa-page .poa-legend { margin-left: 0; }
    }

    /* Dark mode */
    .layout-dark .poa-page { color: #cbd5e1; }
    .layout-dark .poa-page .poa-card { background: #1a1a1a; border-color: #333; }
    .layout-dark .poa-page .poa-card-head { border-bottom-color: #2c2c2c; }
    .layout-dark .poa-page .poa-card-title, .layout-dark .poa-page .poa-tile-value,
    .layout-dark .poa-page .qc-checklist-container label.label-control { color: #e2e8f0; }
    .layout-dark .poa-page .poa-card-icon, .layout-dark .poa-page .poa-tile-icon { background: #23272f; }
    .layout-dark .poa-page .oa-select-request { background: #13263a; border-color: #2c4a6b; color: #9ccaff; }
    .layout-dark .poa-page .poa-tile { background: #141414; border-color: #333; }
    .layout-dark .poa-page .poa-alert { background: #2a2210; border-color: #5c4a1a; border-left-color: #f59e0b; }
    .layout-dark .poa-page .poa-alert-title, .layout-dark .poa-page .poa-alert-text { color: #fcd34d; }
    .layout-dark .poa-page .poa-choice span { background: #222; border-color: #404040; color: #cbd5e1; }
    .layout-dark .poa-page .poa-choice input:checked + span { background: #13263a; border-color: #4a7fd6; color: #9ccaff; }
    .layout-dark .poa-page .poa-field input[readonly] { background: #222; }
    .layout-dark .poa-page .qc-checklist-container { border-color: #333; }
    .layout-dark .poa-page .qc-checklist-container .form-group.row { background: #1a1a1a; border-bottom-color: #2c2c2c; }
    .layout-dark .poa-page .qc-checklist-container .form-group.qc-slab-row:hover,
    .layout-dark .poa-page .qc-checklist-container .form-group.qc-spec-heading { background: #141414; }
    .layout-dark .poa-page .qc-checklist-container .input-group-text { background: #262626; border-color: #404040; color: #e2e8f0; }
    .layout-dark .poa-page .qc-checklist-container .job-order-spec { background: #1f2937; border-color: #334155; color: #c7d7f5; }
</style>
