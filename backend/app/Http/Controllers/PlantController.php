<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlantRequest;
use App\Http\Resources\PlantResource;
use App\Models\Plant;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Plantas', 'Cadastro das plantas e das faixas ideais usadas pelo motor de regras.', weight: 1)]
class PlantController extends Controller
{
    /**
     * Listar plantas
     *
     * Todas as plantas, em ordem alfabética.
     */
    public function index(): AnonymousResourceCollection
    {
        return PlantResource::collection(Plant::orderBy('name')->get());
    }

    /**
     * Cadastrar planta
     *
     * A máxima de cada faixa deve ser maior que a mínima. Temperatura entre -20 e 60 °C; umidade entre 0 e 100 %.
     */
    public function store(PlantRequest $request): JsonResponse
    {
        $plant = Plant::create($request->toModelAttributes());

        return PlantResource::make($plant)->response()->setStatusCode(201);
    }

    /**
     * Buscar planta
     */
    #[PathParameter('plant', 'ID da planta.', example: 1)]
    public function show(Plant $plant): PlantResource
    {
        return PlantResource::make($plant);
    }

    /**
     * Editar planta
     *
     * Análises antigas não mudam: cada uma guarda uma cópia da planta do momento em que foi feita.
     */
    #[PathParameter('plant', 'ID da planta.', example: 1)]
    public function update(PlantRequest $request, Plant $plant): PlantResource
    {
        $plant->update($request->toModelAttributes());

        return PlantResource::make($plant);
    }

    /**
     * Excluir planta
     *
     * O histórico de análises da planta é mantido (com `plantId` nulo).
     */
    #[PathParameter('plant', 'ID da planta.', example: 1)]
    public function destroy(Plant $plant): Response
    {
        $plant->delete();

        return response()->noContent();
    }
}
