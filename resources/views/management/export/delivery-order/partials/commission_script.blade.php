{{-- Delivery Order commission: the Export Order's commission (% of amount or per ton) on this DO's quantity, as on create --}}
<script>
    window.doCommissionTotal = function (eo, rows) {
        eo = eo || {};
        var pct = parseFloat(eo.commission_percentage) || 0;
        var perTon = parseFloat(eo.commission_amount_per_ton) || 0;
        var eoCommission = parseFloat(eo.commission) || 0;

        var eoRows = (eo.packing_items || []).map(function (r) {
            return {
                brand: String(r.brand_id || ''), type: String(r.bag_type_id || ''), size: parseFloat(r.bag_size) || 0,
                mt: parseFloat(r.metric_tons) || 0, amount: parseFloat(r.amount) || 0
            };
        });
        var eoMt = 0, eoAmount = 0;
        eoRows.forEach(function (r) { eoMt += r.mt; eoAmount += r.amount; });

        // The mode the EO's saved total was made with
        var mode = null;
        if (pct > 0 && perTon > 0) {
            mode = Math.abs((eoAmount * pct) / 100 - eoCommission) <= Math.abs(eoMt * perTon - eoCommission) ? 'percentage' : 'per_ton';
        } else if (pct > 0) {
            mode = 'percentage';
        } else if (perTon > 0) {
            mode = 'per_ton';
        }

        // DO row amount = its EO row's amount x (DO qty / EO qty); no matching row: the EO's average rate
        var avgRate = eoMt > 0 ? eoAmount / eoMt : 0;
        var doMt = 0, doAmount = 0;
        (rows || []).forEach(function (row) {
            var mt = parseFloat(row.metric_tons) || 0;
            doMt += mt;
            var match = eoRows.filter(function (r) {
                return r.mt > 0 && r.brand === String(row.brand_id || '') && r.type === String(row.bag_type_id || '')
                    && Math.abs(r.size - (parseFloat(row.bag_size) || 0)) < 0.001;
            })[0];
            doAmount += match ? match.amount * (mt / match.mt) : avgRate * mt;
        });

        var total = !mode ? 0 : (mode === 'percentage' ? (doAmount * pct) / 100 : doMt * perTon);
        return { pct: pct, perTon: perTon, mode: mode, total: total };
    };
</script>
