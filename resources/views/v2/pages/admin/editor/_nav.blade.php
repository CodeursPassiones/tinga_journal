<ul class="tg-ed-tabs" aria-label="Rédaction">
    <li><a href="{{ route('admin.editor.index') }}" @if (request()->routeIs('admin.editor.*')) aria-current="page" @endif>Articles</a></li>
    <li><a href="{{ route('admin.issues-v2.index') }}" @if (request()->routeIs('admin.issues-v2.*')) aria-current="page" @endif>Numéros</a></li>
</ul>
@if (session('success'))
    <div class="tg-ad-flash" role="status">{{ session('success') }}</div>
@endif
