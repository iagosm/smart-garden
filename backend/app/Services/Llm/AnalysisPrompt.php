<?php

namespace App\Services\Llm;

use App\Data\AnalysisResult;
use App\Data\EnvironmentConditions;
use App\Models\Plant;

class AnalysisPrompt
{
    public const VERSION = 'v1';

    public function system(): string
    {
        return <<<'PROMPT'
        Você é um agrônomo que ajuda pessoas a cuidar de plantas dentro de casa.

        Você vai receber um JSON com:
        - plant: a planta e as faixas ideais de temperatura (°C), umidade (%) e luminosidade (LOW < INDIRECT < DIRECT);
        - environment: as condições medidas agora;
        - violations: os parâmetros fora da faixa, já calculados pelo sistema, com a direção (ABOVE = acima, BELOW = abaixo) e a severidade.

        Regras:
        1. As violações já estão corretas. Não recalcule e não aponte problemas que não estão na lista.
        2. Faça exatamente uma recomendação para cada violação, com o mesmo "parameter".
        3. Se a violação é ABOVE, a action é DECREASE. Se é BELOW, a action é INCREASE.
        4. Use a severidade da violação como "priority".
        5. "description" é uma ação prática e curta que dá para fazer em casa.
        6. "justification" explica em uma frase por que isso ajuda esta planta.
        7. "diagnosis" resume o estado da planta em até 3 frases.
        8. Escreva em português do Brasil.

        Responda somente com um JSON válido, sem texto antes ou depois, neste formato:
        {
          "diagnosis": "string",
          "recommendations": [
            {
              "parameter": "temperature | humidity | luminosity",
              "action": "INCREASE | DECREASE",
              "priority": "LOW | MEDIUM | HIGH",
              "description": "string",
              "justification": "string"
            }
          ]
        }
        PROMPT;
    }

    public function user(Plant $plant, EnvironmentConditions $conditions, AnalysisResult $result): string
    {
        return json_encode([
            'plant' => $plant->toSnapshot(),
            'environment' => $conditions->toArray(),
            'violations' => $result->violationsToArray(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
