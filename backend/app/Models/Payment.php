<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** @use HasFactory<\Database\Factories\PaymentFactory> */
    use HasFactory;

    protected $fillable = ['appointment_id', 'amount', 'currency', 'payment_method', 'status', 'transaction_reference'];

    protected function casts(): array { return ['amount' => 'decimal:2']; }

    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
}
