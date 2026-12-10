<?php

namespace App\Http\Requests;

use App\Enums\Luminosity;
use App\Models\Plant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlantRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            /** @example Costela-de-adão */
            'name' => ['required', 'string', 'max:100'],
            /** @example Monstera deliciosa */
            'species' => ['required', 'string', 'max:150'],
            /** @example 20 */
            'parameters.temperature.min' => ['required', 'numeric', 'between:-20,60'],
            /**
             * Deve ser maior que a mínima.
             *
             * @example 30
             */
            'parameters.temperature.max' => ['required', 'numeric', 'between:-20,60', 'gt:parameters.temperature.min'],
            /** @example 60 */
            'parameters.humidity.min' => ['required', 'numeric', 'between:0,100'],
            /**
             * Deve ser maior que a mínima.
             *
             * @example 80
             */
            'parameters.humidity.max' => ['required', 'numeric', 'between:0,100', 'gt:parameters.humidity.min'],
            /** @example INDIRECT */
            'parameters.luminosity' => ['required', Rule::enum(Luminosity::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'species' => 'espécie',
            'parameters.temperature.min' => 'temperatura mínima',
            'parameters.temperature.max' => 'temperatura máxima',
            'parameters.humidity.min' => 'umidade mínima',
            'parameters.humidity.max' => 'umidade máxima',
            'parameters.luminosity' => 'luminosidade',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'string' => 'O campo :attribute deve ser um texto.',
            'numeric' => 'O campo :attribute deve ser um número.',
            'max' => 'O campo :attribute deve ter no máximo :max caracteres.',
            'between' => 'O campo :attribute deve estar entre :min e :max.',
            'parameters.temperature.max.gt' => 'A temperatura máxima deve ser maior que a mínima.',
            'parameters.humidity.max.gt' => 'A umidade máxima deve ser maior que a mínima.',
            'parameters.luminosity' => 'A luminosidade deve ser LOW, INDIRECT ou DIRECT.',
        ];
    }

    public function toModelAttributes(): array
    {
        return Plant::attributesFromPayload($this->validated());
    }
}
