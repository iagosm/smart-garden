<?php

namespace App\Http\Requests;

use App\Data\EnvironmentConditions;
use App\Enums\Luminosity;
use App\Models\Plant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnalysisRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            /** @example 1 */
            'plantId' => ['required', 'integer', 'exists:plants,id'],
            /** @example 32 */
            'environment.temperature' => ['required', 'numeric', 'between:-20,60'],
            /** @example 35 */
            'environment.humidity' => ['required', 'numeric', 'between:0,100'],
            /** @example DIRECT */
            'environment.luminosity' => ['required', Rule::enum(Luminosity::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'plantId' => 'planta',
            'environment.temperature' => 'temperatura',
            'environment.humidity' => 'umidade',
            'environment.luminosity' => 'luminosidade',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'numeric' => 'O campo :attribute deve ser um número.',
            'between' => 'O campo :attribute deve estar entre :min e :max.',
            'plantId.integer' => 'Selecione uma planta válida.',
            'plantId.exists' => 'A planta selecionada não existe.',
            'environment.luminosity' => 'A luminosidade deve ser LOW, INDIRECT ou DIRECT.',
        ];
    }

    public function plant(): Plant
    {
        return Plant::findOrFail($this->validated('plantId'));
    }

    public function conditions(): EnvironmentConditions
    {
        return EnvironmentConditions::fromArray($this->validated('environment'));
    }
}
