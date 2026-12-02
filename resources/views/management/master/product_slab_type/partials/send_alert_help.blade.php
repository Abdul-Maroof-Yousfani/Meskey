{{--
    "Send Alert" switch with its explanation in one box (Product Slab Type create / edit).
    Expects: $sendAlert (bool)
--}}
<div class="alert alert-light border font-small-3 py-2 px-2 mb-2">
    <div class="d-flex align-items-center mb-1">
        <label class="font-weight-bold mb-0 mr-2 cursor-pointer" for="send_alert">
            <i class="ft-bell mr-1 text-primary"></i>Send Alert:
        </label>
        <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" id="send_alert" name="send_alert" value="1" @checked($sendAlert ?? false)>
            <label class="custom-control-label" for="send_alert"></label>
        </div>
    </div>
    <ul class="mb-0 pl-3">
        <li><strong>On:</strong> In Production Output Analysis, if this slab's QC Result is <strong>higher</strong> than the
            Job Order specification, a QC Alert is raised and the plant's users are notified. Their remarks create a re-check request.</li>
        <li><strong>Off:</strong> No alert is sent. The result is only shown in <span class="badge badge-warning">yellow</span> on the form.</li>
        <li>A result equal to or below the spec is <span class="badge badge-success">green</span> and never raises an alert.</li>
        <li>This setting applies to every product that uses this slab type.</li>
    </ul>
</div>
