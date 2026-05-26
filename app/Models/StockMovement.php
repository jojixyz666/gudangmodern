<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'item_id', 'warehouse_id', 'type', 'reference_type', 'reference_id',
        'qty_in', 'qty_out', 'qty_balance', 'unit_id', 'harga',
        'batch', 'expired_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'expired_at' => 'date',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
