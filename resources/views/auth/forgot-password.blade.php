<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reset password | Efcharisto Nexus</title>
        <script src="https://cdn.tailwindcss.com"></script>
        @include('partials.design-system')
    </head>
    <body class="flex min-h-full items-center justify-center px-4 py-12 text-slate-800">
        <main class="w-full max-w-md">
            <div class="mb-8 text-center">
                <a href="{{ route('home') }}" class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#14213d] text-sm font-bold text-white" aria-label="Efcharisto Nexus home">EN</a>
                <p class="mt-4 text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600">Account recovery</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-[#14213d]">Forgot your password?</h1>
                <p class="mt-2 text-sm text-slate-500">Enter your work email and, if it matches an account, we’ll send a reset link.</p>
            </div>

            @if (session('status'))
                <div role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                @csrf
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus class="min-h-11 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                </div>
                <button type="submit" data-loading-label="Sending..." class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100 disabled:opacity-70">Email password reset link</button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-500">
                <a href="{{ route('login') }}" class="font-medium text-indigo-700 hover:text-indigo-900">Back to sign in</a>
            </p>
        </main>
        <script>
            document.querySelector('form').addEventListener('submit', (event) => {
                const button = event.currentTarget.querySelector('button[type="submit"]');

                if (button) {
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                    button.textContent = button.dataset.loadingLabel || 'Submitting...';
                }
            });
        </script>
    </body>
</html>
