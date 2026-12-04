<style>
    /* "Fumigation Required" toggle of the QC rows (label-wrapped, so cloned rows need no ids) */
    .rmqc-switch {
        position: relative;
        display: inline-block;
        width: 40px;
        height: 22px;
        cursor: pointer;
    }

    .rmqc-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .rmqc-slider {
        position: absolute;
        inset: 0;
        background: #ccc;
        border-radius: 22px;
        transition: .2s;
    }

    .rmqc-slider:before {
        content: "";
        position: absolute;
        width: 16px;
        height: 16px;
        left: 3px;
        top: 3px;
        background: #fff;
        border-radius: 50%;
        transition: .2s;
    }

    .rmqc-switch input:checked + .rmqc-slider {
        background: #ff586b;
    }

    .rmqc-switch input:checked + .rmqc-slider:before {
        transform: translateX(18px);
    }
</style>
