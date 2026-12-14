@php
    /*
     | Single source of truth for the admin menu.
     | 'match' = URL patterns (request()->is()) that mark the item as active,
     | so detail pages (e.g. /admin/audits/field/12) keep their parent highlighted.
     */
    $adminNav = [
        ['label' => 'Dashboard',      'short' => 'Dashboard',  'href' => '/admin/dashboard',          'match' => ['admin/dashboard*', 'admin/audit-summary*']],
        ['label' => 'Telephonic',     'short' => 'Telephonic', 'href' => '/admin/audits/telephonic',  'match' => ['admin/audits/telephonic*']],
        ['label' => 'Field',          'short' => 'Field',      'href' => '/admin/audits/field',       'match' => ['admin/audits/field*']],
        ['label' => 'Live',           'short' => 'Live',       'href' => '/admin/audits/live',        'match' => ['admin/audits/live*']],
        ['label' => 'Infrastructure', 'short' => 'Infra',      'href' => '/admin/audits/infra-audit', 'match' => ['admin/audits/infra-audit*']],
        ['label' => 'DMO Districts',  'short' => 'DMOs',       'href' => '/admin/dmos',               'match' => ['admin/dmos*', 'admin/dmo/*']],
        ['label' => 'Hospitals',      'short' => 'Hospitals',  'href' => '/admin/hospitals',          'match' => ['admin/hospitals*']],
        ['label' => 'Alerts',         'short' => 'Alerts',     'href' => '/admin/alerts',             'match' => ['admin/alerts*']],
        ['label' => 'PMJAY Data',     'short' => 'PMJAY Data', 'href' => '/admin/pmjay',              'match' => ['admin/pmjay*'], 'except' => ['admin/pmjay/upload*', 'admin/pmjay/import*']],
    ];

    $isActive = fn (array $item) => request()->is(...$item['match'])
        && ! (isset($item['except']) && request()->is(...$item['except']));
    $importActive = request()->is('admin/pmjay/upload*', 'admin/pmjay/import*');

    $linkBase     = 'px-2.5 py-2 rounded-md whitespace-nowrap transition';
    $linkActive   = 'font-medium text-accent-700 bg-accent-50';
    $linkInactive = 'text-slate-500 hover:text-slate-800 hover:bg-slate-50';
@endphp

<header class="border-b border-slate-200 bg-white/90 backdrop-blur sticky top-0 z-20">
    <div class="max-w-7xl mx-auto px-6">
        <div class="h-16 flex items-center justify-between gap-4">

            <!-- Brand -->
            <a href="/admin/dashboard" class="flex items-center gap-3 shrink-0">
                <span class="h-8 w-8 rounded-md bg-accent-600 text-white flex items-center justify-center text-sm font-semibold">
                    PA
                </span>
                <span class="leading-tight">
                    <span class="block text-sm font-semibold tracking-tight">PMJAY Audit</span>
                    <span class="block text-[11px] text-slate-400 -mt-0.5">Admin Console</span>
                </span>
            </a>

            <!-- Primary nav -->
            <nav class="hidden xl:flex items-center gap-1 text-sm" aria-label="Main">
                @foreach ($adminNav as $item)
                    @php $active = $isActive($item); @endphp
                    <a href="{{ $item['href'] }}"
                       @if ($active) aria-current="page" @endif
                       class="{{ $linkBase }} {{ $active ? $linkActive : $linkInactive }}">{{ $item['label'] }}</a>
                @endforeach

                {{-- MIS dropdown --}}
                @php $misActive = request()->is('admin/mis*'); @endphp
                <div class="relative group">
                    <button type="button" aria-haspopup="true"
                            @if ($misActive) aria-current="page" @endif
                            class="{{ $linkBase }} {{ $misActive ? $linkActive : $linkInactive }} inline-flex items-center gap-1.5 cursor-pointer">
                        MIS <i class="fa-solid fa-chevron-down text-[9px]"></i>
                    </button>
                    <div class="invisible opacity-0 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100 transition
                                absolute left-0 top-full pt-1 z-30">
                        <div class="w-44 rounded-md border border-slate-200 bg-white shadow-lg py-1">
                            <a href="{{ route('admin.mis.dmo') }}"
                               class="block px-3 py-2 text-sm {{ request()->is('admin/mis/dmo*') ? 'text-accent-700 bg-accent-50 font-medium' : 'text-slate-600 hover:bg-slate-50' }}">DMO-wise MIS</a>
                            <a href="{{ route('admin.mis.hospital') }}"
                               class="block px-3 py-2 text-sm {{ request()->is('admin/mis/hospital*') ? 'text-accent-700 bg-accent-50 font-medium' : 'text-slate-600 hover:bg-slate-50' }}">Hospital-wise MIS</a>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Right side -->
            <div class="flex items-center gap-3">
                <a href="/admin/pmjay/upload"
                   @if ($importActive) aria-current="page" @endif
                   class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 whitespace-nowrap rounded-md text-white text-sm font-medium transition
                          {{ $importActive ? 'bg-accent-600 hover:bg-accent-700' : 'bg-slate-900 hover:bg-slate-700' }}">
                    <i class="fa-solid fa-file-import text-xs"></i> Import Data
                </a>
                <div class="flex items-center gap-2.5 pl-4 border-l border-slate-200">
                    <span class="h-8 w-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center text-xs font-semibold">
                        A
                    </span>
                    <span class="hidden 2xl:block text-sm text-slate-600">Admin</span>

                    <form method="POST" action="{{ route('auth.logout') }}">
                        @csrf
                        <button type="submit"
                                title="Log out"
                                class="h-8 w-8 cursor-pointer rounded-md text-slate-400 hover:text-red-600 hover:bg-red-50 flex items-center justify-center transition">
                            <i class="fa-solid fa-arrow-right-from-bracket text-sm"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Mobile nav -->
        <nav class="xl:hidden flex gap-1 overflow-x-auto pb-3 -mt-1 text-sm" aria-label="Main (mobile)">
            @foreach ($adminNav as $item)
                @php $active = $isActive($item); @endphp
                <a href="{{ $item['href'] }}"
                   @if ($active) aria-current="page" @endif
                   class="px-3 py-1.5 rounded-md whitespace-nowrap transition {{ $active ? $linkActive : $linkInactive }}">{{ $item['short'] }}</a>
            @endforeach
            @foreach (['dmo' => 'MIS · DMO', 'hospital' => 'MIS · Hospital'] as $mk => $ml)
                @php $ma = request()->is('admin/mis/' . $mk . '*'); @endphp
                <a href="{{ route('admin.mis.' . $mk) }}" @if ($ma) aria-current="page" @endif
                   class="px-3 py-1.5 rounded-md whitespace-nowrap transition {{ $ma ? $linkActive : $linkInactive }}">{{ $ml }}</a>
            @endforeach
            <a href="/admin/pmjay/upload"
               @if ($importActive) aria-current="page" @endif
               class="sm:hidden px-3 py-1.5 rounded-md whitespace-nowrap transition {{ $importActive ? $linkActive : $linkInactive }}">Import</a>
        </nav>
    </div>
</header>
