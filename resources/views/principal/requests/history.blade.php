<x-layouts.app title="Decision History">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Decision Audit History</h1>
            <p class="mt-1 text-sm text-slate-600">
                Append-only audit log of all attendance correction decisions in {{ $principal->school?->name }}.
            </p>
        </div>

        @include('principal.requests._tabs', [
            'active' => 'history',
            'pendingCount' => $pendingCount,
            'historyCount' => $historyCount,
        ])

        @if ($decisions->isEmpty())
            <x-empty-state
                title="No decisions recorded yet"
                description="Correction decisions for {{ $principal->school?->name }} will appear here once requests are approved or rejected."
                :action-url="route('principal.requests.index')"
                action-label="Go to pending queue"
            />
        @else
            {{-- Mobile cards (360px+) --}}
            <div class="space-y-3 md:hidden">
                @foreach ($decisions as $decision)
                    @php
                        $req = $decision->correctionRequest;
                        $entry = $req->attendanceEntry;
                    @endphp
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="text-base font-semibold text-slate-900">{{ $entry->student->name }}</h2>
                                <p class="text-xs text-slate-600">
                                    {{ $entry->schoolClass->name }} · {{ $entry->date->format('M j, Y') }}
                                </p>
                            </div>
                            <x-state-badge :state="$decision->decision" />
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                            <x-status-badge :status="$decision->previous_status" />
                            <span class="font-semibold text-slate-500" aria-label="to">&rarr;</span>
                            <x-status-badge :status="$decision->resulting_status" />
                        </div>

                        <p class="mt-3 break-words text-sm text-slate-700">{{ $req->reason }}</p>
                        @if ($decision->note)
                            <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 break-words text-xs text-slate-700">
                                <span class="font-semibold">Decision note:</span> {{ $decision->note }}
                            </p>
                        @endif

                        <div class="mt-3 border-t border-slate-100 pt-2.5 text-xs text-slate-500">
                            <p>Requested by {{ $req->requestedBy->name }}</p>
                            <p>Decided by {{ $decision->decidedBy->name }} · {{ $decision->decided_at->format('M j, Y g:i A') }}</p>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Student & Date</th>
                            <th scope="col" class="px-5 py-3.5">Outcome</th>
                            <th scope="col" class="px-5 py-3.5">Status Transition</th>
                            <th scope="col" class="px-5 py-3.5">Reason & Note</th>
                            <th scope="col" class="px-5 py-3.5">Audit Trail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($decisions as $decision)
                            @php
                                $req = $decision->correctionRequest;
                                $entry = $req->attendanceEntry;
                            @endphp
                            <tr class="align-top hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $entry->student->name }}</p>
                                    <p class="text-xs text-slate-600">{{ $entry->schoolClass->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $entry->date->format('M j, Y') }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <x-state-badge :state="$decision->decision" />
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-status-badge :status="$decision->previous_status" />
                                        <span class="text-slate-400" aria-hidden="true">&rarr;</span>
                                        <x-status-badge :status="$decision->resulting_status" />
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Proposed: {{ $req->proposed_status->label() }}
                                    </p>
                                </td>
                                <td class="max-w-xs px-5 py-4">
                                    <p class="break-words text-sm text-slate-700">{{ $req->reason }}</p>
                                    @if ($decision->note)
                                        <p class="mt-1.5 break-words text-xs italic text-slate-600">
                                            Note: "{{ $decision->note }}"
                                        </p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-600">
                                    <p>Req: <span class="font-medium text-slate-800">{{ $req->requestedBy->name }}</span></p>
                                    <p class="mt-0.5">Decided: <span class="font-medium text-slate-800">{{ $decision->decidedBy->name }}</span></p>
                                    <p class="mt-0.5 text-slate-500">{{ $decision->decided_at->format('M j, Y g:i A') }}</p>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pt-2">
                {{ $decisions->links() }}
            </div>
        @endif
    </div>
</x-layouts.app>
