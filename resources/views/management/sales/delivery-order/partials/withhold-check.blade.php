{{-- Advance SO: advance DO amount se zyada ho to save roko aur farq withhold karne ki warning do (create + edit) --}}
<script>
    // Jo advance na DO ki qty mein laga hai na withhold mein
    function doUnusedAdvance() {
        if ($("#sale_order").find("option:selected").data("type") != 10) {
            return 0;
        }
        const rows = $("#soTableBody tr").filter(function () {
            return $(this).find(".qty").length > 0;
        });
        if (!rows.length) {
            return 0;
        }

        // Amount field poore rupay mein round hoti hai, is liye qty x rate se hisaab
        let goods = 0;
        rows.each(function () {
            const rate = parseFloat($(this).find(".rate").val() || $(this).find(".rate_per_mond").val()) || 0;
            goods += (parseFloat($(this).find(".qty").val()) || 0) * rate;
        });

        const advance = parseFloat($("#advance_amount").val()) || 0;
        const jv = parseFloat($("#jv_amount").val()) || 0;
        const withhold = parseFloat($("#withhold_amount").val()) || 0;

        return Math.round((advance + jv - withhold - goods) * 100) / 100;
    }

    $("#ajaxSubmit").on("submit", function (e) {
        const difference = doUnusedAdvance();
        // 1 rupay se kam farq sirf rounding hai
        if (difference < 1) {
            return;
        }

        // Global ajaxSubmit handler document par hai: sirf preventDefault se wo nahi rukta
        e.preventDefault();
        e.stopImmediatePropagation();

        const money = (n) => Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 });
        const withhold = parseFloat($("#withhold_amount").val()) || 0;
        const newWithhold = Math.round((withhold + difference) * 100) / 100;

        Swal.fire({
            icon: 'warning',
            title: 'Withhold Required',
            html: 'The advance is <b>' + money(difference) + '</b> more than the DO amount. Please withhold this difference before saving.' +
                '<br><br>Change Withhold Amount from <b>' + money(withhold) + '</b> to <b>' + money(newWithhold) +
                '</b> and select the Withhold Voucher.',
            confirmButtonText: 'OK'
        });
    });
</script>
