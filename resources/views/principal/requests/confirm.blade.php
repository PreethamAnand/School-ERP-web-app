<x-layouts.app :title="$decisionType === \App\Enums\DecisionType::Approved ? 'Confirm Approval' : 'Confirm Rejection'">
    @php
        $entry = $correctionRequest->attendanceEntry;
        $isApprove = $decisionType === \App\Enums\DecisionType::Approved;
        $actionRoute = $isApprove
            ? route('principal.requests.approve', $correctionRequest)
            : route('principal.requests.reject', $correctionRequest);
    @endphp

    <div class="mx-auto max-w-xl space-y-6">
        <div>
            <a href="{{ route('principal.requests.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-indigo-700 hover:underline">
                &larr; Back to Pending Queue
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                {{ $isApprove ? 'Confirm Approval' : 'Confirm Rejection' }}
            </h1>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-5">
            <p class="text-sm text-slate-700">
                @if ($isApprove)
                    Confirm approval for <span class="font-semibold text-slate-900">{{ $entry->student->name }}</span>
                    ({{ $entry->schoolClass->name }}, {{ $entry->date->format('M j, Y') }}):
                    change attendance from <span class="font-semibold">{{ $entry->status->label() }}</span>
                    to <span class="font-semibold">{{ $correctionRequest->proposed_status->label() }}</span>.
                @else
                    Confirm rejection for <span class="font-semibold text-slate-900">{{ $entry->student->name }}</span>
                    ({{ $entry->schoolClass->name }}, {{ $entry->date->format('M j, Y') }}):
                    keep attendance as <span class="font-semibold">{{ $entry->status->label() }}</span>
                    and decline the request to change to <span class="font-semibold">{{ $correctionRequest->proposed_status->label() }}</span>.
                @endif
            </p>

            <div class="grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Current status</p>
                    <div class="mt-1.5"><x-status-badge :status="$entry->status" /></div>
                </div>
                <div class="border-l border-slate-200 pl-3">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Proposed status</p>
                    <div class="mt-1.5"><x-status-badge :status="$correctionRequest->proposed_status" /></div>
                </div>
            </div>

            <div class="text-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Reason from {{ $correctionRequest->requestedBy->name }}</p>
                <p class="mt-1 break-words text-slate-800">{{ $correctionRequest->reason }}</p>
            </div>

            <form method="POST" action="{{ $actionRoute }}" class="space-y-4 border-t border-slate-100 pt-4" data-disable-on-submit>
                @csrf

                <div>
                    <label for="note" class="block text-sm font-medium text-slate-700">Optional note (recorded in audit log)</label>
                    <textarea
                        id="note"
                        name="note"
                        rows="3"
                        maxlength="500"
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs"
                        placeholder="Add an optional audit note..."
                    >{{ old('note') }}</textarea>
                </div>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('principal.requests.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </a>
                    <button
                        type="submit"
                        data-busy-text="{{ $isApprove ? 'Approving...' : 'Rejecting...' }}"
                        class="{{ $isApprove ? 'inline-flex items-center justify-center rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-emerald-700' : 'inline-flex items-center justify-center rounded-lg border border-rose-600 bg-white px-5 py-2.5 text-sm font-semibold text-rose-700 shadow-xs hover:bg-rose-50' }}"
                    >
                        {{ $isApprove ? 'Confirm Approval' : 'Confirm Rejection' }}
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-layouts.app>
