<x-layouts.app title="Access Denied (403)">
    <div class="mx-auto max-w-lg rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-xs">
        <p class="text-sm font-semibold uppercase tracking-wider text-rose-700">403 · Access Denied</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">You do not have permission to view this page</h1>
        <p class="mt-2 text-sm text-slate-600">
            This action is restricted to authorized roles or assigned classes within your school.
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a
                href="{{ route('home') }}"
                class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700"
            >
                Go to my dashboard
            </a>
        </div>
    </div>
</x-layouts.app>
