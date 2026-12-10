<?php

namespace App\Data;

use App\Enums\ConditionStatus;

final readonly class AnalysisResult
{
    /**
     * @param  Violation[]  $violations
     */
    public function __construct(public array $violations) {}

    public function status(): ConditionStatus
    {
        return $this->hasViolations() ? ConditionStatus::ATTENTION : ConditionStatus::OK;
    }

    public function hasViolations(): bool
    {
        return $this->violations !== [];
    }

    public function violationsToArray(): array
    {
        return array_map(fn (Violation $violation) => $violation->toArray(), $this->violations);
    }
}
