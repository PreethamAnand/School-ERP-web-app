<x-layouts.app title="Class Attendance">
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Class Attendance</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Review submitted attendance for your assigned classes and request corrections where needed.
                </p>
            </div>
            <a
                href="{{ route('teacher.requests.index') }}"
                class="inline-flex w-fit items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50"
            >
                View my requests
            </a>
        </div>

        @if ($assignedClasses->isEmpty())
            <x-empty-state
                title="No classes assigned"
                description="You are not currently assigned to any classes in {{ $teacher->school?->name }}. Contact your school administrator."
            />
        @else
            <section aria-label="Attendance filters" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-5">
                <form method="GET" action="{{ route('teacher.attendance.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-3 sm:items-end">
                    <div>
                        <label for="class_id" class="block text-sm font-medium text-slate-700">Class</label>
                        <select
                            id="class_id"
                            name="class_id"
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs"
                        >
                            @foreach ($assignedClasses as $class)
                                <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="date" class="block text-sm font-medium text-slate-700">Date</label>
                        <input
                            id="date"
                            name="date"
                            type="date"
                            value="{{ $selectedDate }}"
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs"
                        >
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="inline-flex w-full sm:w-auto items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700"
                        >
                            Apply filter
                        </button>
                    </div>
                </form>

                @if ($availableDates->isNotEmpty())
                    <div class="mt-4 border-t border-slate-100 pt-3">
                        <p class="text-xs font-medium text-slate-500">Submitted attendance dates:</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($availableDates as $availableDate)
                                <a
                                    href="{{ route('teacher.attendance.index', ['class_id' => $selectedClass->id, 'date' => $availableDate]) }}"
                                    class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium ring-1 ring-inset {{ $selectedDate === $availableDate ? 'bg-indigo-600 text-white ring-indigo-600' : 'bg-slate-50 text-slate-700 ring-slate-300 hover:bg-slate-100' }}"
                                >
                                    {{ \Carbon\Carbon::parse($availableDate)->format('M j, Y') }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            @if ($entries->isEmpty())
                <x-empty-state
                    title="No attendance submitted"
                    description="There are no submitted attendance entries for {{ $selectedClass->name }} on {{ \Carbon\Carbon::parse($selectedDate)->format('M j, Y') }}."
                />
            @else
                {{-- Mobile cards (360px+) --}}
                <div class="space-y-3 md:hidden">
                    @foreach ($entries as $entry)
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-medium text-slate-500">Roll #{{ $entry->student->roll_no }}</p>
                                    <h2 class="mt-0.5 text-base font-semibold text-slate-900">{{ $entry->student->name }}</h2>
                                </div>
                                <x-status-badge :status="$entry->status" />
                            </div>

                            <p class="mt-2 text-xs text-slate-600">
                                Submitted by {{ $entry->submittedBy->name }} · {{ $entry->submitted_at->format('M j, g:i A') }}
                            </p>

                            <div class="mt-4 border-t border-slate-100 pt-3">
                                @if ($entry->pendingCorrectionRequest)
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/20">
                                            Pending → {{ $entry->pendingCorrectionRequest->proposed_status->label() }}
                                        </span>
                                        <a href="{{ route('teacher.requests.index') }}" class="text-xs font-semibold text-indigo-700 hover:underline">
                                            Track request
                                        </a>
                                    </div>
                                @else
                                    <a
                                        href="{{ route('teacher.corrections.create', $entry) }}"
                                        class="inline-flex w-full items-center justify-center rounded-lg border border-indigo-600 bg-white px-3.5 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50"
                                    >
                                        Request correction
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Desktop table --}}
                <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Roll No</th>
                                <th scope="col" class="px-5 py-3.5">Student</th>
                                <th scope="col" class="px-5 py-3.5">Status</th>
                                <th scope="col" class="px-5 py-3.5">Submitted</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Correction</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($entries as $entry)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-5 py-4 font-mono text-xs text-slate-600">
                                        {{ $entry->student->roll_no }}
                                    </td>
                                    <td class="px-5 py-4 font-medium text-slate-900">
                                        {{ $entry->student->name }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <x-status-badge :status="$entry->status" />
                                    </td>
                                    <td class="px-5 py-4 text-xs text-slate-600">
                                        <p class="font-medium text-slate-800">{{ $entry->submittedBy->name }}</p>
                                        <p>{{ $entry->submitted_at->format('M j, Y g:i A') }}</p>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        @if ($entry->pendingCorrectionRequest)
                                            <a
                                                href="{{ route('teacher.requests.index') }}"
                                                class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/20 hover:bg-amber-100"
                                            >
                                                Pending → {{ $entry->pendingCorrectionRequest->proposed_status->label() }}
                                            </a>
                                        @else
                                            <a
                                                href="{{ route('teacher.corrections.create', $entry) }}"
                                                class="inline-flex items-center rounded-lg border border-indigo-600 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50"
                                            >
                                                Request correction
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>
</x-layouts.app>
