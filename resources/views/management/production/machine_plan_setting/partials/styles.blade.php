{{-- Shared styles: Machine Plan form (create / edit) and Manage Logs. Narrow drawer / mobile layout uses a container query. --}}
<style>
    .mpl { container: mpl / inline-size; padding: 0 2px; color: #334155; }

    /* Cards */
    .mpl-card, .mpl-plant, .mpl-slot, .mpl-stat, .mpl-machine-bar {
        background: #fff;
        border: 1px solid #e6ebf2;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
    }
    .mpl-card, .mpl-plant { padding: 16px; }

    .mpl-locked { display: flex; align-items: center; gap: 8px; margin-bottom: 16px; padding: 10px 14px; border: 1px solid #f5d29a; border-radius: 10px; background: #fff7e8; color: #8a5a00; font-size: 13px; }

    /* Section titles */
    .mpl-section-title { display: flex; flex-direction: column; gap: 2px; margin: 24px 0 12px; }
    .mpl > .mpl-section-title:first-child, .mps-plant-head + .mpl-section-title, .mpl-summary + .mpl-section-title { margin-top: 0; }
    .mpl-section-title span { display: flex; align-items: center; font-size: 15px; font-weight: 700; color: #1e293b; }
    .mpl-section-title span i { width: 30px; height: 30px; margin-right: 10px !important; border-radius: 8px; background: #eef4ff; color: #3466c2; font-size: 14px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .mpl-section-title small { padding-left: 40px; color: #8492a6; font-size: 12px; line-height: 1.4; }

    .mpl-field-label, .mpl-field label, .mpl-grid-head, .mpl-label, .mpl-cell::before {
        font-size: 10.5px; font-weight: 600; color: #7b8794; text-transform: uppercase; letter-spacing: .4px;
    }
    .mpl-field-label { display: block; margin: 0 0 5px; }
    .mpl-details .form-control { height: 40px; border-radius: 8px; }
    .mpl-hint { margin-top: 5px; font-size: 12px; color: #8492a6; line-height: 1.4; }

    /* Plant block (create can have several) */
    .mps-plant-block { margin-top: 24px; padding: 16px; border: 1px solid #dde5f2; border-radius: 14px; background: #f8fafd; }
    .mps-plant-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin: -16px -16px 18px; padding: 12px 16px; border-bottom: 1px solid #dde5f2; border-radius: 14px 14px 0 0; background: #eef4ff; color: #1f3f7a; font-size: 14px; font-weight: 700; }
    .mps-plant-head .mpl-hint { margin: 0; padding: 3px 10px; border-radius: 20px; background: #fff; color: #3466c2; font-weight: 600; }
    .mps-plant-head .mpl-hint:empty { display: none; }
    .mps-machine-source { margin: -4px 0 10px; }

    /* Machine tabs: segmented, scroll sideways */
    .mpl-tabs { display: flex; flex-wrap: nowrap; gap: 4px; margin-bottom: 12px; padding: 4px; overflow-x: auto; border: 0; border-radius: 12px; background: #eef2f7; scrollbar-width: thin; }
    .mpl-tabs .nav-item { flex: 0 0 auto; }
    .mpl-tabs .nav-link { display: flex; align-items: center; gap: 7px; padding: 8px 14px; border: 0; border-radius: 9px; background: transparent; color: #64748b; font-size: 13px; font-weight: 600; white-space: nowrap; }
    .mpl-tabs .nav-link:hover { color: #1e293b; background: rgba(255, 255, 255, .6); }
    .mpl-tabs .nav-link.active { background: #fff; color: #3466c2; box-shadow: 0 1px 3px rgba(16, 24, 40, .12); }
    /* Machine tabs: green = ON, red = OFF */
    .mpl-dot { width: 9px; height: 9px; border-radius: 50%; background: #ef4444; display: inline-block; box-shadow: 0 0 0 3px rgba(239, 68, 68, .15); }
    .mpl-dot.is-on { background: #22c55e; box-shadow: 0 0 0 3px rgba(34, 197, 94, .18); }
    .mpl-tabs .nav-link.is-machine-on { color: #15803d; }
    .mpl-tabs .nav-link.is-machine-off { color: #dc2626; }
    .mpl-tabs .nav-link.is-machine-on.active { color: #15803d; }
    .mpl-tabs .nav-link.is-machine-off.active { color: #dc2626; }
    .mpl-state-badge { padding: 1px 7px; border-radius: 10px; background: #fee2e2; color: #b91c1c; font-size: 10px; font-weight: 700; letter-spacing: .4px; }
    .mpl-state-badge.is-on { background: #dcfce7; color: #15803d; }
    .mpl-off-box { padding: 18px; border: 1px dashed #fecaca; border-radius: 12px; background: #fef2f2; color: #b91c1c; text-align: center; }
    .mpl-tab-count { min-width: 20px; height: 20px; padding: 0 6px; border-radius: 10px; background: #f59e0b; color: #fff; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }

    /* Machine ON / OFF bar */
    .mpl-machine-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; padding: 12px 16px; border-color: #fecaca; border-left: 4px solid #ef4444; background: #fef2f2; }
    .mpl-machine-bar.is-on { border-color: #bbf7d0; border-left-color: #22c55e; background: #f0fdf4; }
    .mpl-machine-name { font-size: 14px; font-weight: 700; color: #1e293b; }
    .mpl-machine-state { margin-top: 2px; font-size: 12px; color: #64748b; }
    .mpl-machine-body.is-off { opacity: .45; pointer-events: none; }

    /* ON / OFF switch */
    .mps-onoff { position: relative; display: inline-flex; align-items: center; gap: 8px; margin: 0; cursor: pointer; user-select: none; }
    .mps-onoff input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .mps-onoff-on, .mps-onoff-off { color: #b6bdc8; font-size: 12px; font-weight: 700; letter-spacing: .5px; transition: color .2s; }
    .mps-onoff-track { position: relative; width: 52px; height: 28px; border-radius: 28px; background: #ef4444; box-shadow: inset 0 1px 3px rgba(0, 0, 0, .2); transition: background .2s; }
    .mps-onoff-knob { position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .3); transition: left .2s; }
    .mps-onoff:not(.is-on) .mps-onoff-off { color: #dc2626; }
    .mps-onoff.is-on .mps-onoff-track { background: #22c55e; }
    .mps-onoff.is-on .mps-onoff-knob { left: 27px; }
    .mps-onoff.is-on .mps-onoff-on { color: #16a34a; }
    .mps-onoff input:focus-visible + .mps-onoff-off + .mps-onoff-track { outline: 2px solid #3466c2; outline-offset: 2px; }
    .mps-onoff input:disabled ~ .mps-onoff-track { opacity: .5; cursor: not-allowed; }

    /* Time slot */
    .mpl-slot { margin-bottom: 12px; padding: 16px; }
    .mpl-slot-head { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px 16px; margin-bottom: 14px; padding-bottom: 14px; border-bottom: 1px solid #eef2f7; }
    .mpl-slot-title { align-self: center; min-width: 80px; font-weight: 700; color: #1e293b; }
    .mpl-slot-time { display: flex; align-items: flex-end; gap: 8px; }
    .mpl-field label { display: block; margin: 0 0 4px; }
    .mpl-field .form-control { width: 140px; height: 38px; border-radius: 8px; }
    .mpl-arrow { padding-bottom: 9px; color: #94a3b8; }
    .mpl-chips { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-left: auto; }
    .mpl-chip { display: inline-grid; grid-template-columns: auto auto; align-items: center; column-gap: 6px; padding: 6px 12px; border-radius: 10px; font-size: 13px; white-space: nowrap; }
    .mpl-chip::before { grid-column: 1 / -1; font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; opacity: .75; }
    .mpl-chip b { font-weight: 700; }
    .mpl-chip-total { background: #eef4ff; color: #3466c2; }
    .mpl-chip-total::before { content: "Slot"; }
    .mpl-chip-down { background: #fff4e5; color: #b45309; }
    .mpl-chip-down::before { content: "Breakdown"; }
    .mpl-chip-run { background: #e8f7ee; color: #1e7e44; }
    .mpl-chip-run::before { content: "Running"; }
    .mpl-slot-remove { width: 32px; height: 32px; border: 1px solid #fde2e2; border-radius: 8px; background: #fff5f5; color: #dc3545; }

    /* Breakdown rows: Reason / Type | From | To | Duration | Remarks | delete */
    .mpl-grid { display: grid; grid-template-columns: minmax(150px, 1.1fr) 118px 118px 72px minmax(150px, 1.6fr) 36px; gap: 8px; align-items: center; }
    .mpl-grid-head { margin-bottom: 6px; padding: 0 11px; }
    /* Machine breakdown rows: From | To | Duration | Reason | Other Remarks | delete */
    .mpl-grid.mpl-grid-bd { grid-template-columns: 118px 118px 72px minmax(150px, 1.1fr) minmax(150px, 1.6fr) 36px; }
    .mpl-row { margin-bottom: 8px; padding: 8px 10px; border: 1px solid #eef2f7; border-radius: 10px; background: #f8fafc; }
    .mpl-cell { min-width: 0; }
    .mpl-row .select2-container { width: 100% !important; }
    .mpl-cell::before { display: none; }
    .mpl-row .form-control { width: 100%; height: 40px; border-radius: 8px; background-color: #fff; }
    .mpl-dur { font-size: 12.5px; font-weight: 700; color: #b45309; }
    .mpl-dur:empty::after { content: "--"; color: #cbd5e1; }
    .mpl-remove { width: 38px; height: 38px; border: 1px solid #fde2e2; border-radius: 8px; background: #fff5f5; color: #dc3545; display: inline-flex; align-items: center; justify-content: center; }
    .mpl-remove:hover { background: #dc3545; color: #fff; }
    .mpl-none { padding: 4px 2px 10px; color: #94a3b8; font-size: 12.5px; font-style: italic; }
    .mpl-add-btn { width: 100%; padding: 9px; border: 1px dashed #b6c8e6; border-radius: 10px; background: #f7faff; color: #3466c2; font-size: 13px; font-weight: 600; }
    .mpl-add-btn:hover { background: #eef4ff; border-color: #3466c2; }
    .mpl-empty-box { padding: 24px; border: 1px dashed #d5dde8; border-radius: 12px; background: #fff; color: #94a3b8; text-align: center; }
    .mpl .is-invalid { border-color: #dc3545 !important; }
    /* ?view=1: read only */
    .mpl-view-only .mpl-add-btn, .mpl-view-only .mpl-remove, .mpl-view-only .mpl-slot-remove { display: none !important; }
    .mpl-off { display: inline-flex; align-items: center; gap: 6px; margin-top: 4px; padding: 5px 12px; border-radius: 20px; background: #f1f5f9; color: #64748b; font-size: 12.5px; }

    /* Manage Logs: plan summary */
    .mpl-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 24px; }
    .mpl-stat { display: flex; align-items: flex-start; gap: 12px; min-width: 0; padding: 14px; }
    .mpl-stat > div { min-width: 0; }
    .mpl-stat-icon { width: 40px; height: 40px; border-radius: 10px; background: #eef4ff; color: #3466c2; font-size: 18px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .mpl-stat:nth-child(2) .mpl-stat-icon { background: #fff4e5; color: #b45309; }
    .mpl-stat:nth-child(3) .mpl-stat-icon { background: #e8f7ee; color: #1e7e44; }
    .mpl-stat:nth-child(4) .mpl-stat-icon { background: #f3efff; color: #7367f0; }
    .mpl-value { margin-top: 2px; font-size: 14px; font-weight: 700; color: #1e293b; overflow-wrap: anywhere; }
    .mpl-sub { font-size: 12px; color: #94a3b8; overflow-wrap: anywhere; }
    .mpl-summary-remarks { grid-column: 1 / -1; padding: 10px 14px; border: 1px solid #f5e3a3; border-radius: 10px; background: #fffbea; color: #7a5d00; font-size: 13px; }

    @container mpl (max-width: 900px) {
        .mpl-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    /* Narrow drawer / mobile: each breakdown row is a small card with labels */
    @container mpl (max-width: 760px) {
        .mpl-card, .mpl-plant, .mpl-slot { padding: 12px; }
        .mps-plant-block { padding: 12px; }
        .mps-plant-head { margin: -12px -12px 14px; padding: 10px 12px; }
        .mpl-section-title small { padding-left: 0; }
        .mpl-machine-bar { padding: 10px 12px; }

        .mpl-slot-head { flex-direction: column; align-items: stretch; }
        .mpl-slot-title { align-self: flex-start; }
        .mpl-slot-time .mpl-field { flex: 1 1 0; min-width: 0; }
        .mpl-field .form-control { width: 100%; }
        .mpl-chips { margin-left: 0; }
        .mpl-chip { flex: 1 1 0; }

        .mpl-grid-head { display: none !important; }
        .mpl-row.mpl-grid {
            grid-template-columns: 1fr 1fr;
            grid-template-areas: "type type" "from to" "rem rem" "dur del";
            gap: 10px 8px;
            padding: 12px;
        }
        .mpl-row.mpl-grid.mpl-grid-bd { grid-template-areas: "from to" "type type" "rem rem" "dur del"; }
        .mpl-cell::before { content: attr(data-label); display: block; margin-bottom: 4px; }
        .mpl-c-type { grid-area: type; }
        .mpl-c-from { grid-area: from; }
        .mpl-c-to { grid-area: to; }
        .mpl-c-rem { grid-area: rem; }
        .mpl-c-dur { grid-area: dur; display: flex; align-items: center; gap: 6px; }
        .mpl-c-dur::before { margin: 0; }
        .mpl-c-del { grid-area: del; justify-self: end; }
        .mpl-c-del::before { display: none; }
        .mpl-row .form-control { height: 40px; }
        .mpl-remove { width: 40px; height: 40px; }
    }

    @media (max-width: 767.98px) {
        .mpl-details .row > [class*="col-"] { margin-top: 10px !important; }
        .mpl-details .row > [class*="col-"]:first-child { margin-top: 0 !important; }
    }

    @container mpl (max-width: 380px) {
        .mpl-summary { gap: 8px; }
        .mpl-stat { padding: 10px; gap: 8px; }
        .mpl-stat-icon { width: 32px; height: 32px; font-size: 15px; }
    }

    /* Dark mode */
    .layout-dark .mpl { color: #cbd5e1; }
    .layout-dark .mpl-card, .layout-dark .mpl-plant, .layout-dark .mpl-slot, .layout-dark .mpl-stat,
    .layout-dark .mpl-machine-bar, .layout-dark .mpl-empty-box { background: #1e1e24; border-color: #33343d; }
    .layout-dark .mpl-machine-bar { border-left-color: #ef4444; background: #2a1a1d; }
    .layout-dark .mpl-machine-bar.is-on { border-left-color: #22c55e; background: #16261d; }
    .layout-dark .mpl-off-box { background: #2a1a1d; border-color: #5c2626; color: #fca5a5; }
    .layout-dark .mps-plant-block { background: #18181d; border-color: #33343d; }
    .layout-dark .mps-plant-head { background: #13263a; border-color: #2c4a6b; color: #cfe3f7; }
    .layout-dark .mps-plant-head .mpl-hint { background: #1e1e24; color: #8ab4ff; }
    .layout-dark .mpl-section-title span, .layout-dark .mpl-slot-title, .layout-dark .mpl-machine-name, .layout-dark .mpl-value { color: #e2e8f0; }
    .layout-dark .mpl-section-title span i, .layout-dark .mpl-stat-icon { background: #13263a; color: #8ab4ff; }
    .layout-dark .mpl-tabs { background: #26272e; }
    .layout-dark .mpl-tabs .nav-link.active { background: #33343d; color: #8ab4ff; }
    .layout-dark .mpl-off { background: #26272e; }
    .layout-dark .mpl-slot-head { border-color: #33343d; }
    .layout-dark .mpl-row { background: #26272e; border-color: #33343d; }
    .layout-dark .mpl-row .form-control { background-color: #1e1e24; }
    .layout-dark .mpl-add-btn { background: #13263a; border-color: #2c4a6b; color: #8ab4ff; }
    .layout-dark .mpl-remove, .layout-dark .mpl-slot-remove { background: #2a1515; border-color: #5c2626; }
</style>
