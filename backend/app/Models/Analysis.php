<?php

namespace App\Models;

use App\Enums\ConditionStatus;
use App\Enums\ProcessingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Analysis extends Model
{
    protected $fillable = [
        'plant_id',
        'plant_snapshot',
        'environment',
        'status',
        'violations',
        'processing_status',
        'diagnosis',
        'recommendations',
        'llm_meta',
    ];

    protected function casts(): array
    {
        return [
            'plant_snapshot' => 'array',
            'environment' => 'array',
            'violations' => 'array',
            'recommendations' => 'array',
            'llm_meta' => 'array',
            'status' => ConditionStatus::class,
            'processing_status' => ProcessingStatus::class,
        ];
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }
}
