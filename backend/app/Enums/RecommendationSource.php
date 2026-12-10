<?php

namespace App\Enums;

enum RecommendationSource: string
{
    case LLM = 'LLM';
    case FALLBACK = 'FALLBACK';
}
