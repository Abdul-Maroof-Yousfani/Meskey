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
        <li><strong>On:</strong> Production Output Analysis mein agar is slab ka QC Result, Job Order ki specification se
            <strong>zyada</strong> aaya, to QC Alert banega aur plant ke users ko notification jaayega. Woh remarks denge to re-check request banegi.</li>
        <li><strong>Off:</strong> Alert nahi jaayega. Form par result sirf <span class="badge badge-warning">yellow</span> dikhega.</li>
        <li>Spec ke barabar ya kam result <span class="badge badge-success">green</span> hai, us par kabhi alert nahi jaata.</li>
        <li>Yeh setting sab products par lagti hai (jaise sirf <strong>Moisture</strong> par on rakhein).</li>
    </ul>
</div>
