<x-layouts.app title="My Requests">
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">My Correction Requests</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Track the status and principal decision outcomes for your submitted correction requests.
                </p>
            </div>
            <a
                href="{{ route('teacher.attendance.index') }}"
                class="inline-flex w-fit items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50"
            >
                Back to attendance
            </a>
        </div>

        @if ($requests->isEmpty())
            <x-empty-state
                title="No correction requests yet"
                description="You have not submitted any attendance correction requests yet."
                :action-url="route('teacher.attendance.index')"
                action-label="Browse class attendance"
            />
        @else
            {{-- Mobile cards (360px+) --}}
            <div class="space-y-3 md:hidden">
                @foreach ($requests as $req)
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="text-base font-semibold text-slate-900">{{ $req->attendanceEntry->student->name }}</h2>
                                <p class="text-xs text-slate-600">
                                    {{ $req->attendanceEntry->schoolClass->name }} · {{ $req->attendanceEntry->date->format('M j, Y') }}
                                </p>
                            </div>
                            <x-state-badge :state="$req->state" />
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                            <x-status-badge :status="$req->original_status" />
                            <span class="font-semibold text-slate-500" aria-label="to">&rarr;</span>
                            <x-status-badge :status="$req->proposed_status" />
                        </div>

                        <p class="mt-3 break-words text-sm text-slate-700">{{ $req->reason }}</p>
                        <p class="mt-2 text-xs text-slate-500">Requested {{ $req->requested_at->format('M j, Y g:i A') }}</p>

                        @if ($req->decision)
                            <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                                <p class="font-semibold text-slate-900">
                                    {{ $req->decision->decision->label() }} by {{ $req->decision->decidedBy->name }}
                                </p>
                                <p class="mt-0.5 text-slate-600">
                                    {{ $req->decision->decided_at->format('M j, Y g:i A') }} · Resulting status: {{ $req->decision->resulting_status->label() }}
                                </p>
                                @if ($req->decision->note)
                                    <p class="mt-1.5 break-words text-slate-700">Note: {{ $req->decision->note }}</p>
                                @endif
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Student & Date</th>
                            <th scope="col" class="px-5 py-3.5">Change</th>
                            <th scope="col" class="px-5 py-3.5">Reason</th>
                            <th scope="col" class="px-5 py-3.5">Outcome</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($requests as $req)
                            <tr class="align-top hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $req->attendanceEntry->student->name }}</p>
                                    <p class="text-xs text-slate-600">{{ $req->attendanceEntry->schoolClass->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $req->attendanceEntry->date->format('M j, Y') }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-status-badge :status="$req->original_status" />
                                        <span class="text-slate-400" aria-hidden="true">&rarr;</span>
                                        <x-status-badge :status="$req->proposed_status" />
                                    </div>
                                    <p class="mt-1.5 text-xs text-slate-500">
                                        Requested {{ $req->requested_at->format('M j, Y g:i A') }}
                                    </p>
                                </td>
                                <td class="max-w-xs px-5 py-4 break-words text-sm text-slate-700">
                                    {{ $req->reason }}
                                </td>
                                <td class="px-5 py-4">
                                    <x-state-badge :state="$req->state" />
                                    @if ($req->decision)
                                        <div class="mt-2 text-xs text-slate-600">
                                            <p class="font-medium text-slate-800">{{ $req->decision->decidedBy->name }}</p>
                                            <p>{{ $req->decision->decided_at->format('M j, Y g:i A') }}</p>
                                            <p class="mt-0.5">Result: {{ $req->decision->resulting_status->label() }}</p>
                                            @if ($req->decision->note)
                                                <p class="mt-1 break-words italic text-slate-700">"{{ $req->decision->note }}"</p>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pt-2">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
</x-layouts.app>
