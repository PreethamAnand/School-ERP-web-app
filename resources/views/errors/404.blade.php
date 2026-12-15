<x-layouts.app title="Not Found (404)">
    <div class="mx-auto max-w-lg rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-xs">
        <p class="text-sm font-semibold uppercase tracking-wider text-slate-600">404 · Not Found</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">The requested record could not be found</h1>
        <p class="mt-2 text-sm text-slate-600">
            The resource does not exist or is not available within your school.
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a
                href="{{ route('home') }}"
                class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700"
            >
                Return home
            </a>
        </div>
    </div>
</x-layouts.app>
