<?php

namespace App\Services\Llm;

use App\Data\AnalysisResult;
use App\Data\Recommendation;
use App\Data\ValidatedResponse;
use App\Data\Violation;
use App\Enums\Action;
use App\Enums\Direction;
use App\Enums\Parameter;
use App\Enums\RecommendationSource;
use App\Enums\Severity;
use App\Exceptions\InvalidLlmResponseException;

class LlmResponseValidator
{
    private const REQUIRED_FIELDS = ['parameter', 'action', 'priority', 'description', 'justification'];

    public function validate(string $content, AnalysisResult $result): ValidatedResponse
    {
        $json = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($content));
        $data = json_decode($json, true);

        if (! is_array($data) || ! $this->isFilledString($data['diagnosis'] ?? null) || ! is_array($data['recommendations'] ?? null)) {
            throw new InvalidLlmResponseException('A resposta da IA não segue o formato esperado.');
        }

        $violations = [];

        foreach ($result->violations as $violation) {
            $violations[$violation->parameter->value] = $violation;
        }

        $recommendations = [];
        $discarded = [];

        foreach ($data['recommendations'] as $item) {
            $reason = $this->rejectionReason($item, $violations, $recommendations);

            if ($reason !== null) {
                $discarded[] = [
                    'description' => is_array($item) && is_string($item['description'] ?? null) ? $item['description'] : '',
                    'reason' => $reason,
                ];

                continue;
            }

            $recommendations[$item['parameter']] = new Recommendation(
                parameter: Parameter::from($item['parameter']),
                action: Action::from($item['action']),
                priority: Severity::from($item['priority']),
                description: trim($item['description']),
                justification: trim($item['justification']),
                source: RecommendationSource::LLM,
            );
        }

        return new ValidatedResponse(trim($data['diagnosis']), array_values($recommendations), $discarded);
    }

    /**
     * @param  array<string, Violation>  $violations
     * @param  array<string, Recommendation>  $accepted
     */
    private function rejectionReason(mixed $item, array $violations, array $accepted): ?string
    {
        if (! is_array($item)) {
            return 'A recomendação não segue o formato esperado.';
        }

        foreach (self::REQUIRED_FIELDS as $field) {
            if (! $this->isFilledString($item[$field] ?? null)) {
                return "O campo \"{$field}\" está ausente ou vazio.";
            }
        }

        $violation = $violations[$item['parameter']] ?? null;

        if ($violation === null) {
            return "Não há violação de \"{$item['parameter']}\" nesta análise.";
        }

        if (isset($accepted[$item['parameter']])) {
            return "Já existe uma recomendação para \"{$item['parameter']}\".";
        }

        $action = Action::tryFrom($item['action']);

        if ($action === null) {
            return "A ação \"{$item['action']}\" não é válida.";
        }

        if ($action !== $violation->direction->correctiveAction()) {
            return $this->contradictionReason($violation);
        }

        if (Severity::tryFrom($item['priority']) === null) {
            return "A prioridade \"{$item['priority']}\" não é válida.";
        }

        return null;
    }

    private function contradictionReason(Violation $violation): string
    {
        $parameter = match ($violation->parameter) {
            Parameter::TEMPERATURE => 'A temperatura',
            Parameter::HUMIDITY => 'A umidade',
            Parameter::LUMINOSITY => 'A luminosidade',
        };

        return $violation->direction === Direction::BELOW
            ? "{$parameter} está abaixo do ideal; a ação correta é aumentar, não diminuir."
            : "{$parameter} está acima do ideal; a ação correta é diminuir, não aumentar.";
    }

    private function isFilledString(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
