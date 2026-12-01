<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionItem extends Model
{
    protected $fillable = ['transaction_id', 'item_id', 'name', 'category_name', 'qty', 'unit', 'price', 'subtotal'];

    protected function casts(): array
    {
        return ['qty' => 'float', 'price' => 'float', 'subtotal' => 'float'];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
