<x-layouts.app title="Request Attendance Correction">
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <a
                href="{{ route('teacher.attendance.index', ['class_id' => $entry->school_class_id, 'date' => $entry->date->toDateString()]) }}"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-indigo-700 hover:underline"
            >
                &larr; Back to Class Attendance
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Request Attendance Correction</h1>
            <p class="mt-1 text-sm text-slate-600">
                Submit a correction request for principal review. Only one pending request is permitted per attendance entry.
            </p>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6">
            <dl class="grid grid-cols-1 gap-4 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Student</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $entry->student->name }}</dd>
                    <dd class="text-xs text-slate-600">Roll #{{ $entry->student->roll_no }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Class</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $entry->schoolClass->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Date</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $entry->date->format('M j, Y') }}</dd>
                </div>
            </dl>

            <form method="POST" action="{{ route('teacher.corrections.store', $entry) }}" class="mt-6 space-y-5" data-disable-on-submit>
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <span class="block text-sm font-medium text-slate-700">Current status (read-only)</span>
                        <div class="mt-1.5 flex min-h-[42px] items-center rounded-lg border border-slate-200 bg-slate-100 px-3.5 py-2">
                            <x-status-badge :status="$entry->status" />
                        </div>
                    </div>

                    <div>
                        <label for="proposed_status" class="block text-sm font-medium text-slate-700">Proposed status</label>
                        <select
                            id="proposed_status"
                            name="proposed_status"
                            required
                            class="mt-1.5 block w-full min-h-[42px] rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs"
                        >
                            <option value="">Select new status...</option>
                            @foreach ($statusOptions as $option)
                                <option value="{{ $option->value }}" @selected(old('proposed_status') === $option->value)>
                                    {{ $option->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('proposed_status')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="reason" class="block text-sm font-medium text-slate-700">Reason for correction</label>
                        <span id="reason-counter" class="text-xs text-slate-500">0 / 500</span>
                    </div>
                    <textarea
                        id="reason"
                        name="reason"
                        rows="4"
                        required
                        minlength="10"
                        maxlength="500"
                        data-char-counter="reason-counter"
                        placeholder="Explain why this attendance record should be updated (10–500 characters)..."
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs placeholder:text-slate-400"
                    >{{ old('reason') }}</textarea>
                    <p class="mt-1 text-xs text-slate-500">Required: 10 to 500 characters.</p>
                    @error('reason')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('teacher.attendance.index', ['class_id' => $entry->school_class_id, 'date' => $entry->date->toDateString()]) }}"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </a>
                    <button
                        type="submit"
                        data-busy-text="Submitting..."
                        class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700"
                    >
                        Submit correction request
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-layouts.app>
