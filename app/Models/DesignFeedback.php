<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesignFeedback extends Model
{
    protected $table = 'design_feedback';

    protected $fillable = [
        'design_sketch_id',
        'user_id',
        'author_type',
        'author_name',
        'comment',
        'action_requested',
    ];

    public function sketch(): BelongsTo
    {
        return $this->belongsTo(DesignSketch::class, 'design_sketch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
