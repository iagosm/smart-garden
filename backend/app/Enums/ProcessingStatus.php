<?php

namespace App\Enums;

enum ProcessingStatus: string
{
    /** A IA respondeu e a resposta passou na validação. */
    case COMPLETED = 'COMPLETED';
    /** Sem violações: a IA não foi chamada. */
    case NOT_REQUIRED = 'NOT_REQUIRED';
    /** A IA deu erro ou passou do tempo limite. */
    case FALLBACK_LLM_UNAVAILABLE = 'FALLBACK_LLM_UNAVAILABLE';
    /** A resposta da IA veio fora do formato ou contradizendo os dados. */
    case FALLBACK_INVALID_RESPONSE = 'FALLBACK_INVALID_RESPONSE';
    /** A IA está desligada: `LLM_BASE_URL` ou `LLM_MODEL` vazio. */
    case FALLBACK_LLM_DISABLED = 'FALLBACK_LLM_DISABLED';
    /** Limite de chamadas por minuto ou de tokens por dia atingido. */
    case FALLBACK_LLM_RATE_LIMITED = 'FALLBACK_LLM_RATE_LIMITED';

    public function isFallback(): bool
    {
        return str_starts_with($this->value, 'FALLBACK_');
    }

    /**
     * @return self[]
     */
    public static function forFilter(string $filter): array
    {
        return match ($filter) {
            'completed' => [self::COMPLETED],
            'not_required' => [self::NOT_REQUIRED],
            'fallback' => array_values(array_filter(self::cases(), fn (self $status) => $status->isFallback())),
        };
    }
}
