<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Location extends Model
{
    protected $fillable = [
        'warehouse_id', 'zona', 'rak', 'kolom', 'baris', 'kapasitas', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get a formatted label for this location e.g. "A-01-02-03"
     */
    public function getLabelAttribute(): string
    {
        return collect([$this->zona, $this->rak, $this->kolom, $this->baris])
            ->filter()
            ->implode('-');
    }
}
