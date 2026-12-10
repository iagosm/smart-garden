<?php

namespace App\Data;

use App\Enums\Action;
use App\Enums\Parameter;
use App\Enums\RecommendationSource;
use App\Enums\Severity;

final readonly class Recommendation
{
    public function __construct(
        public Parameter $parameter,
        public Action $action,
        public Severity $priority,
        public string $description,
        public string $justification,
        public RecommendationSource $source,
    ) {}

    public function toArray(): array
    {
        return [
            'parameter' => $this->parameter->value,
            'action' => $this->action->value,
            'priority' => $this->priority->value,
            'description' => $this->description,
            'justification' => $this->justification,
            'source' => $this->source->value,
        ];
    }
}
