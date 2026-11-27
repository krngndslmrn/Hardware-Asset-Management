<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Sign in | Efcharisto Nexus</title>
        <script src="https://cdn.tailwindcss.com"></script>
        @include('partials.design-system')
    </head>
    <body class="min-h-full bg-[#f8fafc] text-slate-800">
        <main class="mx-auto grid min-h-screen w-full max-w-6xl items-center gap-8 px-4 py-8 sm:px-8 lg:grid-cols-[1fr_0.9fr] lg:gap-16 lg:px-12">
            <section class="hidden rounded-3xl bg-[#14233d] p-10 text-white shadow-xl shadow-slate-900/10 lg:block xl:p-14">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3" aria-label="Efcharisto Nexus home">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-xs font-bold tracking-wide">EN</span>
                    <span>
                        <span class="block text-sm font-semibold">Efcharisto Nexus</span>
                        <span class="mt-0.5 block text-xs text-slate-400">Enterprise operations</span>
                    </span>
                </a>
                <p class="mt-20 text-xs font-semibold uppercase tracking-[0.18em] text-blue-200">One connected workspace</p>
                <h1 class="mt-4 max-w-md text-4xl font-semibold leading-tight tracking-tight">Operations, with a clearer view.</h1>
                <p class="mt-4 max-w-md text-sm leading-7 text-slate-300">Access the tools and information your team needs to manage assets, purchasing, inventory, and maintenance.</p>
                <div class="mt-10 grid grid-cols-2 gap-3">
                    @foreach (['Assets & equipment', 'Procurement', 'Inventory & warehouse', 'Operations & maintenance'] as $workspace)
                        <div class="flex items-center gap-2.5 rounded-xl border border-white/10 bg-white/[0.04] px-3 py-3 text-xs font-medium text-slate-200">
                            <span class="flex h-5 w-5 items-center justify-center rounded-md bg-white/10 text-[10px] text-blue-200" aria-hidden="true">✓</span>
                            {{ $workspace }}
                        </div>
                    @endforeach
                </div>
                <p class="mt-16 text-xs text-slate-400">Secure access for authorized company users.</p>
            </section>

            <section class="mx-auto w-full max-w-md">
                <div class="mb-8 text-center lg:text-left">
                    <a href="{{ route('home') }}" class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#14233d] text-xs font-bold tracking-wide text-white lg:mx-0" aria-label="Efcharisto Nexus home">EN</a>
                    <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-[#425f8a]">Welcome back</p>
                    <h2 class="mt-2 text-2xl font-semibold tracking-tight text-[#14233d] sm:text-3xl">Sign in to your workspace</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-500">Use your authorized company account to continue.</p>
                </div>

                @if (session('status'))
                    <div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-[0_12px_40px_rgba(15,23,42,0.06)] sm:p-8">
                    @csrf

                    @if ($errors->any())
                        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                            class="min-h-11 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-3">
                            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                            <a href="{{ route('password.request') }}" class="text-sm font-medium text-[#425f8a] hover:text-[#14233d]">Forgot password?</a>
                        </div>
                        <div class="relative">
                            <input id="password" name="password" type="password" autocomplete="current-password" required
                                class="min-h-11 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 pr-16 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                            <button type="button" id="toggle-password" aria-controls="password" aria-pressed="false" class="absolute inset-y-0 right-0 px-3 text-sm font-semibold text-slate-500 hover:text-[#1d3154]">Show</button>
                        </div>
                    </div>

                    <button type="submit" data-loading-label="Signing in..." class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100 disabled:cursor-wait disabled:opacity-70">
                        Sign in
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-500 lg:text-left">
                    <a href="{{ route('home') }}" class="font-medium text-[#425f8a] hover:text-[#14233d]">Back to home</a>
                </p>
            </section>
        </main>
        <script>
            const passwordInput = document.getElementById('password');
            const togglePassword = document.getElementById('toggle-password');

            togglePassword.addEventListener('click', () => {
                const isVisible = passwordInput.type === 'text';
                passwordInput.type = isVisible ? 'password' : 'text';
                togglePassword.textContent = isVisible ? 'Show' : 'Hide';
                togglePassword.setAttribute('aria-pressed', String(! isVisible));
            });

            document.querySelector('form').addEventListener('submit', (event) => {
                const submitButton = event.currentTarget.querySelector('button[type="submit"]');

                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.setAttribute('aria-busy', 'true');
                    submitButton.textContent = submitButton.dataset.loadingLabel || 'Submitting...';
                }
            });
        </script>
    </body>
</html>
