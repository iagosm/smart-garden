<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlantRequest;
use App\Http\Resources\PlantResource;
use App\Models\Plant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PlantController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PlantResource::collection(Plant::orderBy('name')->get());
    }

    public function store(PlantRequest $request): JsonResponse
    {
        $plant = Plant::create($request->toModelAttributes());
        return PlantResource::make($plant)->response()->setStatusCode(201);
    }

    public function show(Plant $plant): PlantResource
    {
        return PlantResource::make($plant);
    }

    public function update(PlantRequest $request, Plant $plant): PlantResource
    {
        $plant->update($request->toModelAttributes());

        return PlantResource::make($plant);
    }

    public function destroy(Plant $plant): Response
    {
        $plant->delete();

        return response()->noContent();
    }
}