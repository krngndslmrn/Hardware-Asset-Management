<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Efcharisto Nexus manages construction hardware, purchasing, inventory, reports, and maintenance operations.">
        <title>Efcharisto Nexus | Enterprise Operations Platform</title>
        <script src="https://cdn.tailwindcss.com"></script>
        @include('partials.design-system')
    </head>
    <body class="bg-white text-slate-800 antialiased">
        <header class="border-b border-slate-100 bg-white">
            <nav aria-label="Landing page navigation" class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-5 sm:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#14213d] text-sm font-bold text-white">EN</span>
                    <span>
                        <span class="block text-base font-semibold text-[#14213d]">Efcharisto Nexus</span>
                        <span class="block text-xs text-slate-500">Enterprise operations platform</span>
                    </span>
                </a>
                <div class="flex items-center gap-3 sm:gap-6">
                    <a href="#about" class="hidden text-sm font-medium text-slate-600 hover:text-indigo-700 sm:inline">About</a>
                    <a href="#modules" class="hidden text-sm font-medium text-slate-600 hover:text-indigo-700 sm:inline">Platform</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100">Sign in</a>
                    @endauth
                </div>
            </nav>
        </header>

        <main>
            <section class="relative overflow-hidden bg-[#14233d]">
                <div class="pointer-events-none absolute -right-32 -top-40 h-[28rem] w-[28rem] rounded-full bg-blue-400/10 blur-3xl"></div>
                <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-5 py-20 sm:px-8 sm:py-28 lg:grid-cols-[1.1fr_0.9fr]">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-indigo-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            One connected workspace
                        </span>
                        <h1 class="mt-6 text-4xl font-semibold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">Run your operations with clarity.</h1>
                        <p class="mt-6 max-w-xl text-lg leading-8 text-slate-300">Manage construction hardware, purchasing, warehouse stock, reports, and maintenance in one centralized platform.</p>
                        <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-lg bg-indigo-500 px-6 text-sm font-semibold text-white shadow-lg shadow-indigo-950/20 transition hover:bg-indigo-400 focus:outline-none focus:ring-4 focus:ring-indigo-300/30">
                                {{ auth()->check() ? 'Go to dashboard' : 'Sign in to your workspace' }}
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" /></svg>
                            </a>
                            <a href="#about" class="inline-flex min-h-12 items-center justify-center rounded-lg border border-white/20 px-6 text-sm font-semibold text-white transition hover:bg-white/10">Explore the platform</a>
                        </div>
                        <p class="mt-5 text-xs text-slate-400">Secure access for authorized company users.</p>
                    </div>

                    <div class="rounded-2xl border border-white/10 bg-white/[0.06] p-5 shadow-2xl shadow-slate-950/20 backdrop-blur sm:p-7">
                        <div class="flex items-start justify-between gap-4 border-b border-white/10 pb-5">
                            <div>
                                <p class="text-sm font-semibold text-white">Operations at a glance</p>
                                <p class="mt-1 text-xs text-slate-400">One platform, connected workflows</p>
                            </div>
                            <span class="rounded-lg bg-indigo-400/15 px-2.5 py-1 text-xs font-medium text-indigo-200">Nexus</span>
                        </div>
                        <div class="mt-5 grid grid-cols-2 gap-3">
                            @foreach ([
                                ['number' => '01', 'title' => 'Hardware & Asset Management', 'description' => 'Track construction equipment'],
                                ['number' => '02', 'title' => 'Procurement & Purchasing Management', 'description' => 'Manage requests and suppliers'],
                                ['number' => '03', 'title' => 'Inventory & Warehouse Management', 'description' => 'Monitor stock and transactions'],
                                ['number' => '04', 'title' => 'Reports & Monitoring Management', 'description' => 'Review stock and activity reports'],
                                ['number' => '05', 'title' => 'Operations & Maintenance Management', 'description' => 'Manage condition and repairs'],
                            ] as $module)
                                <div class="rounded-xl border border-white/10 bg-white/[0.04] p-4">
                                    <p class="text-xs font-semibold text-indigo-300">{{ $module['number'] }}</p>
                                    <p class="mt-2 text-sm font-semibold text-white">{{ $module['title'] }}</p>
                                    <p class="mt-1 text-xs text-slate-400">{{ $module['description'] }}</p>
                                </div>
                            @endforeach
                            <div class="flex items-center justify-center rounded-xl border border-dashed border-white/15 p-4 text-center">
                                <p class="text-xs leading-5 text-slate-400">Shared visibility.<br>Smarter day-to-day work.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="about" class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
                <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr] lg:items-start">
                    <div>
                        <p class="text-sm font-semibold text-indigo-600">About the system</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#14213d]">A clearer view of the work behind your business.</h2>
                    </div>
                    <p class="text-base leading-8 text-slate-600">Efcharisto Nexus brings construction and maintenance operations into one place. Teams can track tools and equipment, manage suppliers and purchases, monitor stock across warehouses, review transaction reports, and record repairs.</p>
                </div>
            </section>

            <section id="modules" class="border-y border-slate-100 bg-slate-50">
                <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
                    <div class="max-w-2xl">
                        <p class="text-sm font-semibold text-indigo-600">One connected platform</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#14213d]">Built around your operational essentials.</h2>
                        <p class="mt-4 leading-7 text-slate-600">A shared foundation for the equipment, supplies, people, and processes your teams depend on.</p>
                    </div>
                    <div class="mt-9 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ([
                            ['title' => 'Hardware & Asset Management', 'description' => 'Add, update, view, and monitor construction hardware and equipment.', 'number' => '01'],
                            ['title' => 'Procurement & Purchasing Management', 'description' => 'Manage purchase requests, suppliers, and purchased items.', 'number' => '02'],
                            ['title' => 'Inventory & Warehouse Management', 'description' => 'Monitor stock quantities, available items, and stock-in/stock-out.', 'number' => '03'],
                            ['title' => 'Reports & Monitoring Management', 'description' => 'View inventory reports, stock summaries, and transaction records.', 'number' => '04'],
                            ['title' => 'Operations & Maintenance Management', 'description' => 'Manage equipment condition, maintenance requests, and repair records.', 'number' => '05'],
                        ] as $module)
                            <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-xs font-bold text-indigo-700">{{ $module['number'] }}</span>
                                <h3 class="mt-5 font-semibold leading-6 text-[#14213d]">{{ $module['title'] }}</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-600">{{ $module['description'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="mx-auto max-w-7xl px-5 py-16 sm:px-8">
                <div class="flex flex-col items-start justify-between gap-6 rounded-2xl bg-indigo-50 p-7 sm:flex-row sm:items-center sm:p-10">
                    <div>
                        <h2 class="text-2xl font-semibold tracking-tight text-[#14213d]">Welcome to a more connected workspace.</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ auth()->check() ? 'Your workspace is ready.' : 'Sign in with your company account to continue to the dashboard.' }}</p>
                    </div>
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">Go to dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">Sign in</a>
                    @endauth
                </div>
            </section>
        </main>
        <footer class="border-t border-slate-100">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-6 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                <span class="font-medium text-slate-700">Efcharisto Nexus</span>
                <span>Construction hardware, purchasing, inventory, reports, and maintenance in one workspace.</span>
            </div>
        </footer>
    </body>
</html>
