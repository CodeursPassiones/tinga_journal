@if (session('success'))
    <div class="tg-ad-flash" role="status">{{ session('success') }}</div>
@endif
@if (session('warning'))
    <div class="tg-ad-alert" role="alert">{{ session('warning') }}</div>
@endif
