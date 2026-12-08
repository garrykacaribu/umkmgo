<script>
document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-toggle]');
    if (t) {
        var el = document.getElementById(t.dataset.toggle);
        if (el) { el.hidden = !el.hidden; t.setAttribute('aria-expanded', String(!el.hidden)); }
    }
    var pw = e.target.closest('[data-toggle-pw]');
    if (pw) {
        var inp = document.getElementById(pw.dataset.togglePw);
        if (inp) { inp.type = inp.type === 'password' ? 'text' : 'password'; pw.setAttribute('aria-label', inp.type === 'password' ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi'); }
    }
    var cl = e.target.closest('[data-close]');
    if (cl) { cl.closest('.toast').remove(); }
    var cp = e.target.closest('[data-copy]');
    if (cp) {
        var text = cp.dataset.copy;
        (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(function () {
            cp.dataset.label = cp.dataset.label || cp.textContent; cp.textContent = 'Tersalin'; setTimeout(function () { cp.textContent = cp.dataset.label; }, 1500);
        }).catch(function () {});
    }
    var cf = e.target.closest('[data-confirm]');
    if (cf && !window.confirm(cf.dataset.confirm)) { e.preventDefault(); }
});
document.querySelectorAll('[data-autohide]').forEach(function (el) { setTimeout(function () { el.remove(); }, 5000); });
var firstErr = document.querySelector('[aria-invalid="true"]');
if (firstErr) { firstErr.focus({ preventScroll: true }); firstErr.scrollIntoView({ block: 'center' }); }
</script>
