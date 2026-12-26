<?php

namespace App\Models;

use App\Enums\BillStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bill extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'student_id',
        'title',
        'description',
        'amount',
        'paid_amount',
        'due_date',
        'status',
        'receipt_number',
        'paid_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_date' => 'date',
            'status' => BillStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Get the student this bill belongs to.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * Get all payment submissions for this bill.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(BillPayment::class);
    }

    /**
     * Get the most recent payment submission for this bill.
     */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(BillPayment::class)->latestOfMany();
    }

    /**
     * Ensure this paid bill has an official serial receipt number.
     */
    public function ensureReceiptNumber(): string
    {
        if (! $this->receipt_number) {
            $this->receipt_number = sprintf('INV-%s-%05d', now()->format('Ym'), $this->id);
            $this->paid_at ??= now();
            $this->save();
        }

        return $this->receipt_number;
    }

    /**
     * Determine if the bill is overdue (due_date < today AND not fully paid).
     */
    protected function isOverdue(): Attribute
    {
        return Attribute::get(function () {
            return $this->due_date->lt(now()->startOfDay())
                && $this->status !== BillStatus::Paid;
        });
    }

    /**
     * Remaining unpaid balance on this bill (supports partial installments).
     */
    public function remainingAmount(): float
    {
        if ($this->status === BillStatus::Paid) {
            return 0.0;
        }

        return max(0.0, round((float) $this->amount - (float) ($this->paid_amount ?? 0), 2));
    }

    public function formattedRemainingAmount(): string
    {
        return 'Rp '.number_format($this->remainingAmount(), 0, ',', '.');
    }

    public function formattedPaidAmount(): string
    {
        return 'Rp '.number_format((float) ($this->paid_amount ?? 0), 0, ',', '.');
    }

    /**
     * Format the amount as IDR currency string.
     */
    public function formattedAmount(): string
    {
        return 'Rp '.number_format((float) $this->amount, 0, ',', '.');
    }
}
