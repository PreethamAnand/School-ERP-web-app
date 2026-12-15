<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title . ' — ' . config('app.name') : config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-indigo-600 focus:px-3 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Skip to main content
    </a>

    @auth
        @php
            $authUser = auth()->user();
            $authUser->loadMissing('school');
        @endphp
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3 py-3.5">
                    <div class="flex min-w-0 items-center gap-3">
                        <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-semibold text-slate-900 hover:text-indigo-700">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white">
                                SA
                            </span>
                            <span class="truncate text-base sm:text-lg">School Attendance ERP</span>
                        </a>
                        @if ($authUser->school)
                            <span class="hidden sm:inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-300">
                                {{ $authUser->school->name }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="text-right leading-tight">
                            <p class="text-sm font-medium text-slate-900">{{ $authUser->name }}</p>
                            <p class="text-xs text-slate-600">
                                {{ $authUser->role->label() }}
                                @if ($authUser->school)
                                    <span class="sm:hidden">· {{ $authUser->school->name }}</span>
                                @endif
                            </p>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" data-disable-on-submit>
                            @csrf
                            <button
                                type="submit"
                                data-busy-text="Signing out..."
                                class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50"
                            >
                                Sign out
                            </button>
                        </form>
                    </div>
                </div>

                <nav aria-label="Primary navigation" class="-mb-px flex flex-wrap gap-1 border-t border-slate-100 pt-1">
                    @if ($authUser->isTeacher())
                        <a
                            href="{{ route('teacher.attendance.index') }}"
                            class="inline-flex items-center border-b-2 px-3 py-2.5 text-sm font-medium {{ request()->routeIs('teacher.attendance.*', 'teacher.corrections.*') ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
                        >
                            Class Attendance
                        </a>
                        <a
                            href="{{ route('teacher.requests.index') }}"
                            class="inline-flex items-center border-b-2 px-3 py-2.5 text-sm font-medium {{ request()->routeIs('teacher.requests.*') ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
                        >
                            My Requests
                        </a>
                    @else
                        <a
                            href="{{ route('principal.requests.index') }}"
                            class="inline-flex items-center border-b-2 px-3 py-2.5 text-sm font-medium {{ request()->routeIs('principal.requests.index', 'principal.requests.confirm') ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
                        >
                            Pending Queue
                        </a>
                        <a
                            href="{{ route('principal.requests.history') }}"
                            class="inline-flex items-center border-b-2 px-3 py-2.5 text-sm font-medium {{ request()->routeIs('principal.requests.history') ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
                        >
                            Decision History
                        </a>
                    @endif
                </nav>
            </div>
        </header>
    @endauth

    <main id="main-content" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 sm:py-8">
        <div aria-live="polite" class="space-y-3 mb-6 empty:hidden">
            @if (session('success'))
                <div role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 shadow-xs">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        <p class="font-semibold">Success</p>
                        <p class="mt-0.5 text-emerald-800">{{ session('success') }}</p>
                    </div>
                </div>
            @endif
        </div>

        <div aria-live="assertive" class="space-y-3 mb-6 empty:hidden">
            @if (session('error'))
                <div role="alert" class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 shadow-xs">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        <p class="font-semibold">Action could not be completed</p>
                        <p class="mt-0.5 text-rose-800">{{ session('error') }}</p>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 shadow-xs">
                    <p class="font-semibold">Please review the following issues:</p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-5 text-rose-800">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            Shared School Attendance ERP · Fictional sample data only
        </div>
    </footer>
</body>
</html>
