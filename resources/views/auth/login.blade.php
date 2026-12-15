<x-layouts.app title="Sign In">
    <div class="mx-auto max-w-5xl space-y-8">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-start">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8 lg:col-span-5">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white">
                        SA
                    </span>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-slate-900">School Attendance ERP</h1>
                        <p class="text-xs text-slate-600">Attendance Correction Workflow</p>
                    </div>
                </div>

                <p class="mt-4 text-sm text-slate-600">
                    Sign in with a teacher or principal account to review attendance records and manage correction requests.
                </p>

                <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" data-disable-on-submit>
                    @csrf

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">Email address</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs placeholder:text-slate-400"
                            placeholder="teacher1.oakridge@school.test"
                        >
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs placeholder:text-slate-400"
                            placeholder="password"
                        >
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        data-busy-text="Signing in..."
                        class="inline-flex w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700"
                    >
                        Sign in
                    </button>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8 lg:col-span-7">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Sample Accounts</h2>
                        <p class="mt-0.5 text-xs text-slate-600">
                            Password for every account is <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-slate-800">password</code>.
                        </p>
                    </div>
                </div>

                @if ($sampleAccounts->isEmpty())
                    <div class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600">
                        No sample accounts found. Run <code class="font-mono text-slate-800">php artisan migrate:fresh --seed</code> to populate demo schools and users.
                    </div>
                @else
                    {{-- Mobile cards (360px+) --}}
                    <div class="mt-4 space-y-3 md:hidden">
                        @foreach ($sampleAccounts as $account)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-slate-900">{{ $account->name }}</p>
                                        <p class="text-xs text-slate-600">{{ $account->school?->name }}</p>
                                    </div>
                                    <span class="inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $account->isPrincipal() ? 'bg-indigo-50 text-indigo-800 ring-1 ring-inset ring-indigo-600/20' : 'bg-slate-200 text-slate-800' }}">
                                        {{ $account->role->label() }}
                                    </span>
                                </div>
                                <p class="mt-2 break-all font-mono text-xs text-slate-700">{{ $account->email }}</p>
                                @if ($account->isTeacher())
                                    <p class="mt-1 text-xs text-slate-600">
                                        Classes: {{ $account->assignedClasses->pluck('name')->join(', ') ?: 'None' }}
                                    </p>
                                @endif
                                <button
                                    type="button"
                                    data-fill-login
                                    data-email="{{ $account->email }}"
                                    data-password="password"
                                    class="mt-3 inline-flex w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                                >
                                    Fill credentials
                                </button>
                            </div>
                        @endforeach
                    </div>

                    {{-- Desktop table --}}
                    <div class="mt-4 hidden overflow-hidden rounded-xl border border-slate-200 md:block">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th scope="col" class="px-4 py-3">User</th>
                                    <th scope="col" class="px-4 py-3">School & Scope</th>
                                    <th scope="col" class="px-4 py-3">Email</th>
                                    <th scope="col" class="px-4 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach ($sampleAccounts as $account)
                                    <tr>
                                        <td class="px-4 py-3 align-top">
                                            <p class="font-medium text-slate-900">{{ $account->name }}</p>
                                            <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $account->isPrincipal() ? 'bg-indigo-50 text-indigo-800 ring-1 ring-inset ring-indigo-600/20' : 'bg-slate-100 text-slate-700' }}">
                                                {{ $account->role->label() }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 align-top text-xs text-slate-600">
                                            <p class="font-medium text-slate-800">{{ $account->school?->name }}</p>
                                            @if ($account->isTeacher())
                                                <p class="mt-0.5">{{ $account->assignedClasses->pluck('name')->join(', ') ?: 'No classes' }}</p>
                                            @else
                                                <p class="mt-0.5">All school requests</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 align-top font-mono text-xs text-slate-700">
                                            {{ $account->email }}
                                        </td>
                                        <td class="px-4 py-3 align-top text-right">
                                            <button
                                                type="button"
                                                data-fill-login
                                                data-email="{{ $account->email }}"
                                                data-password="password"
                                                class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                            >
                                                Fill
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
