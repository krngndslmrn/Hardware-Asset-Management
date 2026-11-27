<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>@yield('page-title', 'Dashboard') | Efcharisto Nexus</title>
        <script src="https://cdn.tailwindcss.com"></script>
        @include('partials.design-system')
    </head>
    <body class="min-h-full bg-slate-50 text-slate-800 antialiased">
        @php
            $navigationItems = [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard'],
                ['label' => 'Hardware & Asset Management', 'route' => 'assets.index', 'active' => 'assets.*'],
                ['label' => 'Procurement & Purchasing Management', 'route' => 'purchase-requests.index', 'active' => ['purchase-requests.*', 'purchase-orders.*', 'suppliers.*']],
                ['label' => 'Inventory & Warehouse Management', 'route' => 'inventory.index', 'active' => 'inventory.*'],
                ['label' => 'Sales & Transactions', 'route' => 'sales.index', 'active' => 'sales.*'],
                ['label' => 'Reports & Monitoring Management', 'route' => 'reports.index', 'active' => ['reports.*']],
                ['label' => 'Operations & Maintenance Management', 'route' => 'maintenance-requests.index', 'active' => ['maintenance-requests.*', 'maintenance-work-orders.*']],
            ];
        @endphp

        <div class="min-h-screen md:flex">
            <aside class="hidden w-72 shrink-0 flex-col bg-[#14233d] text-slate-200 md:sticky md:top-0 md:flex md:h-screen">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 border-b border-white/10 px-5 py-5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-xs font-bold tracking-wide text-white">EN</span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-white">Efcharisto Nexus</span>
                        <span class="mt-0.5 block text-[11px] text-slate-400">Enterprise operations</span>
                    </span>
                </a>

                <nav aria-label="Main navigation" class="flex-1 overflow-y-auto px-3 py-5">
                    <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-500">Workspace</p>
                    <div class="mt-3 space-y-1">
                        @foreach ($navigationItems as $item)
                            @if ($item['route'])
                                <a href="{{ route($item['route']) }}"
                                    @class([
                                        'group flex items-center justify-between gap-3 rounded-xl border px-3 py-2.5 text-[13px] font-medium transition duration-150',
                                        'border-white/10 bg-white/10 text-white shadow-sm' => request()->routeIs(...(array) $item['active']),
                                        'border-transparent text-slate-300 hover:border-white/5 hover:bg-white/5 hover:text-white' => ! request()->routeIs(...(array) $item['active']),
                                    ])>
                                    <span class="flex min-w-0 items-center gap-3">
                                        <span @class([
                                            'flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[10px] font-semibold',
                                            'bg-white/10 text-white' => request()->routeIs(...(array) $item['active']),
                                            'bg-white/5 text-slate-400 group-hover:text-slate-200' => ! request()->routeIs(...(array) $item['active']),
                                        ]) aria-hidden="true">{{ $loop->first ? 'OV' : str_pad((string) $loop->iteration - 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="leading-5">{{ $item['label'] }}</span>
                                    </span>
                                    @if (request()->routeIs(...(array) $item['active']))
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-blue-300" aria-hidden="true"></span>
                                    @endif
                                </a>
                            @else
                                <div class="flex items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-500" title="This module is not available yet">
                                    <span>{{ $item['label'] }}</span>
                                    <span class="shrink-0 rounded bg-white/5 px-1.5 py-0.5 text-[10px] uppercase tracking-wide text-slate-500">Soon</span>
                                </div>
                            @endif
                        @endforeach
                        @can('manage-staff')
                            <a href="{{ route('staff.index') }}"
                                @class([
                                    'mt-1 flex items-center justify-between gap-3 rounded-xl border px-3 py-2.5 text-[13px] font-medium transition duration-150',
                                    'border-white/10 bg-white/10 text-white shadow-sm' => request()->routeIs('staff.*'),
                                    'border-transparent text-slate-300 hover:border-white/5 hover:bg-white/5 hover:text-white' => ! request()->routeIs('staff.*'),
                                ])>
                                <span class="flex items-center gap-3">
                                    <span @class([
                                        'flex h-7 w-7 items-center justify-center rounded-lg text-[10px] font-semibold',
                                        'bg-white/10 text-white' => request()->routeIs('staff.*'),
                                        'bg-white/5 text-slate-400' => ! request()->routeIs('staff.*'),
                                    ]) aria-hidden="true">ST</span>
                                    <span>Staff accounts</span>
                                </span>
                            </a>
                        @endcan
                    </div>
                </nav>

                <div class="border-t border-white/10 p-4">
                    <div class="flex items-center gap-3 rounded-xl border border-white/5 bg-white/[0.04] p-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-400/10 text-xs font-semibold text-emerald-300" aria-hidden="true">✓</span>
                        <span>
                            <span class="block text-xs font-semibold text-slate-100">Workspace active</span>
                            <span class="mt-0.5 block text-[11px] text-slate-400">Signed in securely</span>
                        </span>
                    </div>
                </div>
            </aside>

            <div class="min-w-0 flex-1">
                <header class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/95 backdrop-blur">
                    <div class="flex min-h-[68px] items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                        <div class="flex min-w-0 items-center gap-3">
                            <details class="relative md:hidden">
                                <summary class="flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50" aria-label="Open navigation">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6.75h16M4 12h16M4 17.25h16" />
                                    </svg>
                                </summary>
                                <nav aria-label="Mobile navigation" class="absolute left-0 top-12 z-30 w-[min(20rem,calc(100vw-2rem))] rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                                    @foreach ($navigationItems as $item)
                                        @if ($item['route'])
                                            <a href="{{ route($item['route']) }}" @class([
                                                'block rounded-xl px-3 py-2.5 text-sm font-medium transition',
                                                'bg-slate-100 text-[#1d3154]' => request()->routeIs(...(array) $item['active']),
                                                'text-slate-700 hover:bg-slate-50' => ! request()->routeIs(...(array) $item['active']),
                                            ])>{{ $item['label'] }}</a>
                                        @else
                                            <span class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm text-slate-400">
                                                {{ $item['label'] }}
                                                <span class="text-[10px] uppercase tracking-wide">Soon</span>
                                            </span>
                                        @endif
                                    @endforeach
                                    @can('manage-staff')
                                        <a href="{{ route('staff.index') }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100">Staff accounts</a>
                                    @endcan
                                </nav>
                            </details>
                            <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-2 md:hidden" aria-label="Efcharisto Nexus dashboard">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#14233d] text-[10px] font-bold tracking-wide text-white">EN</span>
                            </a>
                            <div class="min-w-0">
                                <p class="hidden text-xs font-medium text-slate-400 xl:block">Efcharisto Nexus <span class="px-1 text-slate-300">/</span> Workspace</p>
                                <h1 class="truncate text-lg font-semibold tracking-tight text-[#14213d] sm:mt-0.5 sm:text-xl">@yield('page-title', 'Dashboard')</h1>
                            </div>
                        </div>

                        <div class="flex min-w-0 shrink-0 items-center gap-2 sm:gap-4">
                            <form method="GET" action="{{ route('dashboard') }}" role="search" class="hidden min-w-0 sm:block">
                                <label for="global-search" class="sr-only">Search assets, inventory, and purchase requests</label>
                                <div class="relative">
                                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <circle cx="10.8" cy="10.8" r="6.8" />
                                        <path stroke-linecap="round" d="m16 16 4.25 4.25" />
                                    </svg>
                                    <input id="global-search" name="q" value="{{ request()->routeIs('dashboard') ? request('q') : '' }}" placeholder="Search assets, stock, requests..." class="h-10 w-40 rounded-lg border border-slate-200 bg-slate-50 pl-9 pr-3 text-sm outline-none transition focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-100 lg:w-52 xl:w-64">
                                </div>
                            </form>
                            <a href="{{ route('dashboard') }}#pending-approvals" class="relative hidden h-10 w-10 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100 sm:flex" aria-label="Open pending approvals" title="Pending approvals and service requests">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.25 18.75a2.25 2.25 0 0 1-4.5 0m9-2.25H5.25l1.5-1.5v-4.125a5.25 5.25 0 1 1 10.5 0V15l1.5 1.5Z" />
                                </svg>
                                @if (request()->routeIs('dashboard') && $pendingApprovalsCount > 0)
                                    <span data-pending-count="{{ $pendingApprovalsCount }}" class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">{{ $pendingApprovalsCount }}</span>
                                @endif
                            </a>
                            <div class="hidden h-8 w-px bg-slate-200 sm:block"></div>
                            @auth
                                <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-sm font-semibold text-indigo-700">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                                    <span class="hidden min-w-0 text-left md:block">
                                        <span class="block max-w-36 truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</span>
                                        <span class="block text-xs text-slate-500">{{ auth()->user()->role->label() }}</span>
                                    </span>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-4 focus:ring-slate-100" aria-label="Log out">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5m5 5H3m9-9h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5" />
                                            </svg>
                                            <span class="hidden md:inline">Log out</span>
                                        </button>
                                    </form>
                                </div>
                            @else
                                <a href="{{ route('login') }}" class="rounded-lg px-2 py-2 text-sm font-medium text-indigo-700 transition hover:bg-indigo-50 focus:outline-none focus:ring-4 focus:ring-indigo-100">Sign in</a>
                            @endauth
                        </div>
                    </div>
                </header>

                <main class="mx-auto w-full max-w-[1600px] px-4 py-5 sm:px-6 sm:py-7 lg:px-8 xl:px-10">
                    @yield('content')
                </main>
            </div>
        </div>
        <script>
            document.addEventListener('submit', (event) => {
                const submittedForm = event.target;

                if (!(submittedForm instanceof HTMLFormElement)) {
                    return;
                }

                if (submittedForm.dataset.confirm && ! window.confirm(submittedForm.dataset.confirm)) {
                    event.preventDefault();

                    return;
                }

                const submitButton = submittedForm.querySelector('button[type="submit"]');

                if (!submitButton) {
                    return;
                }

                submitButton.disabled = true;
                submitButton.setAttribute('aria-busy', 'true');
                submitButton.textContent = submitButton.dataset.loadingLabel || 'Submitting...';
            });
        </script>
    </body>
</html>
