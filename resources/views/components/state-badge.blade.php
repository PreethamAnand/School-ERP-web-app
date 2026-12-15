@props(['state'])

@php
    if ($state instanceof \App\Enums\CorrectionRequestState || $state instanceof \App\Enums\DecisionType) {
        $enum = $state;
    } else {
        $enum = \App\Enums\CorrectionRequestState::from((string) $state);
    }
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ' . $enum->badgeClasses()]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
    <span>{{ $enum->label() }}</span>
</span>
