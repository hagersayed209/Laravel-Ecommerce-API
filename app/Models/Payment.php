<?php

namespace App\Models;

use App\Enum\PaymentProvider;
use App\Enum\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;
    //attributes
    protected $fillable = [
        'order_id',
        'user_id',
        'provider',
        'payment_intent_id',
        'paypal_order_id',
        'paypal_capture_id',
        'amount',
        'currency',
        'status',
        'metadata',
        'completed_at'
    ];

    //casts
    protected $casts = [
        'metadata' => 'array',
        'completed_at' => 'datetime',
        'amount' => 'decimal:2',
        'provider' => PaymentProvider::class,
        'status' => PaymentStatus::class,
    ];

    // defining relationships
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function canTransitionTo(PaymentStatus $newStatus): bool
{
    return match ($this->status) {

        // pending → completed OR failed
        PaymentStatus::PENDING => in_array($newStatus, [
            PaymentStatus::COMPLETED,
            PaymentStatus::FAILED,
        ]),

        // completed → refunded
        PaymentStatus::COMPLETED => in_array($newStatus, [
            PaymentStatus::REFUNDED,
        ]),

        // failed = final
        PaymentStatus::FAILED => false,

        // refunded = final
        PaymentStatus::REFUNDED => false,
    };
}
    public function changeStatus(
    PaymentStatus $newStatus,
    array $metadata = []
): void {

    if (!$this->canTransitionTo($newStatus)) {

        throw new \Exception(
            "Invalid payment transition from {$this->status->value} to {$newStatus->value}"
        );
    }

    $this->update([
        'status' => $newStatus,
        'metadata' => array_merge(
            $this->metadata ?? [],
            $metadata
        )
    ]);
}

    // marke as completed
 public function markAsCompleted(
    ?string $transactionId = null,
    array $metadata = []
): void {

    $this->changeStatus(
        PaymentStatus::COMPLETED,
        $metadata
    );

    $this->update([
        'payment_intent_id' => $transactionId,
        'completed_at' => now(),
    ]);

    if ($this->order) {
        $this->order->markAsPaid($transactionId);
    }
}
    
 

    // mark as failed
   public function markAsFailed(array $metadata = []): void
{
    $this->changeStatus(
        PaymentStatus::FAILED,
        $metadata
    );

    if ($this->order) {
        $this->order->markAsFailed();
    }
}
    public function markAsRefunded(array $metadata = []): void
{
    $this->changeStatus(
        PaymentStatus::REFUNDED,
        $metadata
    );
}

    // is fianl
    public function isFinal(): bool
{
    return in_array($this->status, [
        PaymentStatus::COMPLETED,
        PaymentStatus::FAILED,
        PaymentStatus::REFUNDED,
    ]);
}
}