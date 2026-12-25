<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ModelConfig extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'provider_id',
        'slug',
        'name',
        'model_name',
        'endpoint_override',
        'context_window',
        'temperature',
        'max_tokens',
        'input_cost_per_1k',
        'output_cost_per_1k',
        'monthly_budget_usd',
        'fallback_model_config_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:2',
            'input_cost_per_1k' => 'decimal:6',
            'output_cost_per_1k' => 'decimal:6',
            'monthly_budget_usd' => 'decimal:2',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ModelProvider::class, 'provider_id');
    }

    public function fallbackModel(): BelongsTo
    {
        return $this->belongsTo(self::class, 'fallback_model_config_id');
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class, 'model_config_id');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(ModelUsage::class, 'model_config_id');
    }

    public function estimateCost(int $promptTokens, int $completionTokens): float
    {
        return round(
            (($promptTokens / 1000) * (float) $this->input_cost_per_1k)
            + (($completionTokens / 1000) * (float) $this->output_cost_per_1k),
            6
        );
    }
}
