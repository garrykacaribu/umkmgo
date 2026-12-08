@if($errors->any())
    <div class="err-summary" role="alert"><x-icon name="alert" size="sm" /> <b>Periksa {{ $errors->count() }} isian yang ditandai merah</b> sebelum melanjutkan.</div>
@endif
