<?php

namespace App\Services;

use App\Models\CorrectionDecision;
use App\Models\CorrectionRequest;

readonly class CorrectionDecisionResult
{
    public function __construct(
        public string $status,
        public string $message,
        public CorrectionRequest $correctionRequest,
        public ?CorrectionDecision $decision = null,
    ) {}

    public function isDecided(): bool
    {
        return $this->status === 'decided';
    }

    public function isAlreadyDecided(): bool
    {
        return $this->status === 'already_decided';
    }

    public function isStale(): bool
    {
        return $this->status === 'stale';
    }
}
