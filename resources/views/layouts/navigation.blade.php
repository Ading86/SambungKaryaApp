<nav x-data="{ open: false }" @keydown.escape.window="open = false" class="sticky top-0 z-30 border-b border-line bg-white">
    <div class="content-shell flex h-[72px] items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" aria-label="SambungKarya, ke beranda" class="shrink-0"><x-logo/></a>

        <div class="hidden items-center gap-2 sm:flex">
            <a href="{{ auth()->user()->homeUrl() }}" class="site-nav-link site-nav-link-idle">Kembali ke ruang kerja</a>
            <a href="{{ route('account.edit') }}" @if(request()->routeIs('account.edit')) aria-current="page" @endif
               @class(['site-nav-link', 'site-nav-link-active' => request()->routeIs('account.edit'), 'site-nav-link-idle' => ! request()->routeIs('account.edit')])>Pengaturan akun</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm text-danger hover:border-danger/30 hover:bg-danger-soft">Keluar</button>
            </form>
        </div>

        <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="account-navigation" class="btn btn-outline btn-sm sm:hidden">
            <x-icon name="menu" class="size-5"/><span>Menu</span>
        </button>
    </div>

    <div id="account-navigation" x-show="open" x-cloak x-transition @click.outside="open = false" class="border-t border-line bg-white p-3 sm:hidden">
        <a href="{{ auth()->user()->homeUrl() }}" @click="open = false" class="mobile-nav-link mobile-nav-link-idle">Kembali ke ruang kerja</a>
        <a href="{{ route('account.edit') }}" @click="open = false" @if(request()->routeIs('account.edit')) aria-current="page" @endif
           @class(['mobile-nav-link', 'mobile-nav-link-active' => request()->routeIs('account.edit'), 'mobile-nav-link-idle' => ! request()->routeIs('account.edit')])>Pengaturan akun</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="mobile-nav-link w-full text-danger hover:bg-danger-soft">Keluar</button>
        </form>
    </div>
</nav>
