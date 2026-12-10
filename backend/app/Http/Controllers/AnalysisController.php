<?php

namespace App\Http\Controllers;

use App\Enums\ProcessingStatus;
use App\Http\Requests\AnalysisRequest;
use App\Http\Resources\AnalysisResource;
use App\Models\Analysis;
use App\Services\AnalysisService;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

#[Group('Análises', 'Análise das condições do ambiente e histórico.', weight: 2)]
class AnalysisController extends Controller
{
    /**
     * Histórico de análises
     *
     * Paginado (15 por página), da mais recente para a mais antiga.
     * Filtro `processing`: `completed` (IA respondeu), `fallback` (recomendações padrão) ou `not_required` (sem violações).
     */
    #[QueryParameter('page', 'Número da página.', type: 'int', default: 1, example: 1)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            /**
             * Mostra só as análises desta planta.
             *
             * @example 1
             */
            'plantId' => ['nullable', 'integer'],
            /**
             * `completed`: a IA respondeu. `fallback`: recomendações padrão. `not_required`: sem violações.
             *
             * @example fallback
             */
            'processing' => ['nullable', Rule::in(['completed', 'fallback', 'not_required'])],
        ], [
            'plantId.integer' => 'O filtro de planta deve ser um número.',
            'processing.in' => 'Filtro inválido. Use completed, fallback ou not_required.',
        ]);

        $analyses = Analysis::query()
            ->when($filters['plantId'] ?? null, fn ($query, $plantId) => $query->where('plant_id', $plantId))
            ->when($filters['processing'] ?? null, fn ($query, $processing) => $query->whereIn('processing_status', ProcessingStatus::forFilter($processing)))
            ->latest()
            ->latest('id')
            ->paginate(15);

        return AnalysisResource::collection($analyses);
    }

    /**
     * Analisar condições
     *
     * 1. O motor de regras compara as condições com as faixas da planta e calcula as violações e a severidade.
     * 2. Se houver violação, a IA escreve o diagnóstico e uma recomendação por violação.
     * 3. O backend valida a resposta e descarta recomendações que contradizem os dados (ex.: diminuir a temperatura quando ela está abaixo do mínimo).
     * 4. Se a IA falhar, estiver desligada ou no limite de uso, a análise usa as recomendações padrão.
     *
     * `processingStatus`: `COMPLETED`, `NOT_REQUIRED`, `FALLBACK_LLM_DISABLED`, `FALLBACK_LLM_UNAVAILABLE`,
     * `FALLBACK_INVALID_RESPONSE` ou `FALLBACK_LLM_RATE_LIMITED`.
     */
    public function store(AnalysisRequest $request, AnalysisService $service): JsonResponse
    {
        $analysis = $service->analyze($request->plant(), $request->conditions());

        return AnalysisResource::make($analysis)->response()->setStatusCode(201);
    }
}
