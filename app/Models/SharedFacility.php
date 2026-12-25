<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SharedFacility extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'label',
        'route_name',
        'description',
        'position_x',
        'position_y',
        'position_z',
        'accent_hex',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'position_x' => 'float',
            'position_y' => 'float',
            'position_z' => 'float',
        ];
    }

    public function toOfficePayload(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'label' => $this->label,
            'description' => $this->description,
            'position' => [
                'x' => (float) $this->position_x,
                'y' => (float) $this->position_y,
                'z' => (float) $this->position_z,
            ],
            'accent_hex' => $this->accent_hex,
            'url' => route($this->route_name),
        ];
    }
}
