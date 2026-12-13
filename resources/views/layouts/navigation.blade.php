<nav class="border-b border-slate-200 bg-slate-950 text-white"><div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6 lg:px-8">
    <a href="{{ route('admin.dashboard') }}" class="font-bold">{{ config('app.name', 'إبرولاب') }}</a>
    <div class="flex flex-wrap items-center gap-3 text-sm"><a href="{{ route('admin.dashboard') }}">{{ __('admin.nav.dashboard') }}</a><a href="{{ route('admin.products.index') }}">{{ __('admin.nav.products') }}</a><a href="{{ route('profile.edit') }}">{{ __('admin.nav.profile') }}</a><span class="text-slate-300">{{ Auth::user()->name }}</span><form method="POST" action="{{ route('logout') }}">@csrf<button>{{ __('admin.nav.logout') }}</button></form></div>
</div></nav>
