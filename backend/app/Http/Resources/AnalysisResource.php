<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnalysisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** Nulo se a planta foi excluída depois da análise. */
            'plantId' => $this->plant_id,
            /**
             * Cópia da planta no momento da análise.
             *
             * @var array{name: string, species: string, parameters: array{temperature: array{min: float, max: float}, humidity: array{min: float, max: float}, luminosity: 'LOW'|'INDIRECT'|'DIRECT'}}
             */
            'plant' => $this->plant_snapshot,
            /** @var array{temperature: float, humidity: float, luminosity: 'LOW'|'INDIRECT'|'DIRECT'} */
            'environment' => $this->environment,
            'status' => $this->status,
            /**
             * Parâmetros fora da faixa. Temperatura e umidade trazem `expectedMin`/`expectedMax`; luminosidade traz `expected`.
             *
             * @var list<array{parameter: 'temperature'|'humidity'|'luminosity', expectedMin?: float, expectedMax?: float, expected?: string, actual: float|string, direction: 'ABOVE'|'BELOW', deviation: float, severity: 'LOW'|'MEDIUM'|'HIGH'}>
             */
            'violations' => $this->violations,
            'processingStatus' => $this->processing_status,
            /** Diagnóstico escrito pela IA (nulo sem violações ou no fallback). */
            'diagnosis' => $this->diagnosis,
            /**
             * Uma recomendação por violação. `source`: LLM (aceita pela validação) ou FALLBACK (recomendação padrão).
             *
             * @var list<array{parameter: 'temperature'|'humidity'|'luminosity', action: 'INCREASE'|'DECREASE', priority: 'LOW'|'MEDIUM'|'HIGH', description: string, justification: string, source: 'LLM'|'FALLBACK'}>
             */
            'recommendations' => $this->recommendations,
            /**
             * Métricas da chamada à IA (nulo quando a IA não foi chamada). `cached`: resposta reaproveitada, sem gastar tokens.
             *
             * @var array{model: string, promptVersion: string, latencyMs: int|null, tokens: array{prompt: int, completion: int, total: int}|null, cached: bool, discarded: list<array{description: string, reason: string}>}|null
             */
            'llm' => $this->llm_meta,
            'createdAt' => $this->created_at,
        ];
    }
}
