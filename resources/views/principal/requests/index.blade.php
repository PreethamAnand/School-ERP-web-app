<x-layouts.app title="Pending Correction Requests">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Attendance Correction Requests</h1>
            <p class="mt-1 text-sm text-slate-600">
                Review and decide pending attendance correction requests for {{ $principal->school?->name }}.
            </p>
        </div>

        @include('principal.requests._tabs', [
            'active' => 'pending',
            'pendingCount' => $pendingCount,
            'historyCount' => $historyCount,
        ])

        @if ($pendingRequests->isEmpty())
            <x-empty-state
                title="No pending requests"
                description="All attendance correction requests for {{ $principal->school?->name }} have been reviewed."
                :action-url="route('principal.requests.history')"
                action-label="View decision history"
            />
        @else
            <div class="space-y-4">
                @foreach ($pendingRequests as $req)
                    @php
                        $entry = $req->attendanceEntry;
                        $isStale = $req->isStale();
                    @endphp
                    <article class="rounded-2xl border {{ $isStale ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200 bg-white' }} p-5 shadow-xs sm:p-6">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-lg font-semibold text-slate-900">{{ $entry->student->name }}</h2>
                                    <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-700">
                                        Roll #{{ $entry->student->roll_no }}
                                    </span>
                                    <x-state-badge :state="$req->state" />
                                </div>
                                <p class="mt-1 text-sm text-slate-600">
                                    {{ $entry->schoolClass->name }} · {{ $entry->date->format('M j, Y') }}
                                </p>
                            </div>

                            <div class="text-xs text-slate-600 sm:text-right">
                                <p>Requested by <span class="font-semibold text-slate-900">{{ $req->requestedBy->name }}</span></p>
                                <p class="mt-0.5">{{ $req->requested_at->format('M j, Y g:i A') }}</p>
                            </div>
                        </div>

                        @if ($isStale)
                            <div role="status" class="mt-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                                <span class="font-semibold">Stale request warning:</span>
                                Attendance is currently <span class="font-semibold">{{ $entry->status->label() }}</span>, but was
                                <span class="font-semibold">{{ $req->original_status->label() }}</span> when requested. Approval will be blocked; you may reject this request.
                            </div>
                        @endif

                        <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 sm:max-w-md">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Current status</p>
                                <div class="mt-1.5">
                                    <x-status-badge :status="$entry->status" />
                                </div>
                            </div>
                            <div class="border-l border-slate-200 pl-3">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Proposed status</p>
                                <div class="mt-1.5">
                                    <x-status-badge :status="$req->proposed_status" />
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Reason</p>
                            <p class="mt-1 break-words text-sm text-slate-800">{{ $req->reason }}</p>
                        </div>

                        <div class="mt-5 flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <a
                                href="{{ route('principal.requests.confirm', [$req, 'reject']) }}"
                                data-decision-trigger
                                data-mode="reject"
                                data-action="{{ route('principal.requests.reject', $req) }}"
                                data-student="{{ $entry->student->name }}"
                                data-class-name="{{ $entry->schoolClass->name }}"
                                data-date="{{ $entry->date->format('M j, Y') }}"
                                data-current-status="{{ $entry->status->label() }}"
                                data-proposed-status="{{ $req->proposed_status->label() }}"
                                class="inline-flex w-full sm:w-auto items-center justify-center rounded-lg border border-rose-600 bg-white px-4 py-2 text-sm font-semibold text-rose-700 shadow-xs hover:bg-rose-50"
                            >
                                Reject request
                            </a>

                            <a
                                href="{{ route('principal.requests.confirm', [$req, 'approve']) }}"
                                data-decision-trigger
                                data-mode="approve"
                                data-action="{{ route('principal.requests.approve', $req) }}"
                                data-student="{{ $entry->student->name }}"
                                data-class-name="{{ $entry->schoolClass->name }}"
                                data-date="{{ $entry->date->format('M j, Y') }}"
                                data-current-status="{{ $entry->status->label() }}"
                                data-proposed-status="{{ $req->proposed_status->label() }}"
                                class="inline-flex w-full sm:w-auto items-center justify-center rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-emerald-700"
                            >
                                Approve correction
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $pendingRequests->links() }}
            </div>
        @endif
    </div>

    <dialog
        id="decision-confirm-dialog"
        aria-labelledby="decision-confirm-title"
        aria-describedby="decision-confirm-summary"
        class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50"
    >
        <form id="decision-confirm-form" method="POST" action="" class="p-6" data-disable-on-submit>
            @csrf
            <h2 id="decision-confirm-title" class="text-lg font-bold text-slate-900">Confirm Decision</h2>
            <p id="decision-confirm-summary" class="mt-2 text-sm text-slate-700"></p>

            <div class="mt-4">
                <label for="decision-confirm-note" class="block text-sm font-medium text-slate-700">
                    Optional note (recorded in audit log)
                </label>
                <textarea
                    id="decision-confirm-note"
                    name="note"
                    rows="3"
                    maxlength="500"
                    placeholder="Add an optional audit note..."
                    class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs placeholder:text-slate-400"
                ></textarea>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button
                    id="decision-confirm-cancel"
                    type="button"
                    class="inline-flex w-full sm:w-auto items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Cancel
                </button>
                <button id="decision-confirm-submit" type="submit">
                    Confirm
                </button>
            </div>
        </form>
    </dialog>
</x-layouts.app>
