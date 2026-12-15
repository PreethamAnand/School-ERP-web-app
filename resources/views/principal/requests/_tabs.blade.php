@props(['active', 'pendingCount', 'historyCount'])

<div class="border-b border-slate-200">
    <nav aria-label="Principal request tabs" class="-mb-px flex gap-6">
        <a
            href="{{ route('principal.requests.index') }}"
            class="inline-flex items-center gap-2 border-b-2 py-3 text-sm font-semibold {{ $active === 'pending' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
        >
            <span>Pending Queue</span>
            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $active === 'pending' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-700' }}">
                {{ $pendingCount }}
            </span>
        </a>

        <a
            href="{{ route('principal.requests.history') }}"
            class="inline-flex items-center gap-2 border-b-2 py-3 text-sm font-semibold {{ $active === 'history' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
        >
            <span>Decision History</span>
            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $active === 'history' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-700' }}">
                {{ $historyCount }}
            </span>
        </a>
    </nav>
</div>
