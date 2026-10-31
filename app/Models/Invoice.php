<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Domain\Invoices\Enums\InvoiceStatus;
use Brick\Money\Money;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Invoice extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'status' => InvoiceStatus::class,
        'issue_date' => 'date',
        'due_date' => 'date',
        'sent_at' => 'datetime',
        'metadata' => 'array',
        'tax_rate' => 'float',
        'subtotal_amount' => MoneyCast::class,
        'discount_amount' => MoneyCast::class,
        'tax_amount' => MoneyCast::class,
        'total_amount' => MoneyCast::class,
    ];
    protected static function booted(): void
    {
        static::updating(function (self $invoice) {
            if ($invoice->getOriginal('status') !== InvoiceStatus::Draft) {
                if ($invoice->isDirty(['total_amount', 'client_id', 'issue_date'])) {
                    throw new Exception('Invoice sudah dikirim dan tidak bisa diedit lagi!');
                }
            }
        });

        static::deleting(function (self $invoice) {
             if ($invoice->status !== InvoiceStatus::Draft) {
                 throw new Exception('Invoice yang sudah aktif tidak boleh dihapus.');
             }
        });
    }

    // Helper untuk cek apakah boleh edit di UI
    public function isEditable(): bool
    {
        return $this->status === InvoiceStatus::Draft;
    }

    public function getBalanceAttribute(): Money
    {
        $paidAmount = (int) $this->payments()->sum('amount');
        $paidMoney = Money::ofMinor($paidAmount, $this->currency ?? 'IDR');

        if ($this->total_amount) {
             return $this->total_amount->minus($paidMoney);
        }

        return Money::ofMinor(0, $this->currency ?? 'IDR');
    }

    // --- RELATIONS ---
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
