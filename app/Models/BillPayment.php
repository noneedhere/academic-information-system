<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class BillPayment extends Model
{
    protected $fillable = [
        'bill_id',
        'student_id',
        'verified_by',
        'reference_code',
        'method',
        'amount',
        'status',
        'proof_path',
        'notes',
        'admin_notes',
        'paid_at',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::Pending;
    }

    public function methodLabel(): string
    {
        return match ($this->method) {
            'qris' => 'QRIS Instant',
            'virtual_account' => 'Virtual Account',
            default => 'Bank Transfer',
        };
    }

    public function formattedAmount(): string
    {
        return 'Rp '.number_format((float) $this->amount, 0, ',', '.');
    }

    protected function proofUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->proof_path) {
                return null;
            }

            return Storage::disk('public')->url($this->proof_path);
        });
    }
}
