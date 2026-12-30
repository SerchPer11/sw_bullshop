<?php

namespace App\Models\Bussiness;

use App\Models\User;
use Database\Factories\Bussiness\OrderReturnFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReturn extends Model
{
    /** @use HasFactory<OrderReturnFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'order_id',
        'inspected_by',
        'received_at',
        'criteria',
        'inspection_notes',
        'refund_amount',
        'refund_status',
        'stripe_refund_id',
        'stripe_idempotency_key',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'criteria' => 'array',
            'refund_amount' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function inspectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }
}
