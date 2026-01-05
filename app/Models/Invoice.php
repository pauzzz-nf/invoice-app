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

final class Invoice extends Model
{
    protected $guarded = [];

    protected $casts = [
        'status' => InvoiceStatus::class,
        'issue_date' => 'date',
        'due_date' => 'date',
        'sent_at' => 'datetime',
        'metadata' => 'array',
        'total_amount' => MoneyCast::class, // Penting!
    ];

    // --- LOGIC IMMUTABILITY ---
    protected static function booted(): void
    {
        static::updating(function (self $invoice) {
            // Jika status sebelumnya BUKAN Draft, maka invoice terkunci.
            // Kecuali kita cuma mau update statusnya aja (misal dari Sent -> Paid).
            if ($invoice->getOriginal('status') !== InvoiceStatus::Draft) {
                if ($invoice->isDirty(['total_amount', 'client_id', 'issue_date'])) {
                    throw new Exception('Invoice sudah dikirim dan tidak bisa diedit lagi!');
                }
            }
        });

        // Hapus item juga dilarang kalau bukan draft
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
        // Hitung total yang sudah dibayar
        $paidAmount = $this->payments->sum('amount');
        $paidMoney = Money::ofMinor((int) $paidAmount, $this->currency ?? 'IDR');

        // Total Tagihan - Sudah Dibayar
        if ($this->total_amount) {
             return $this->total_amount->minus($paidMoney);
        }

        return Money::ofMinor(0, 'IDR');
    }

    // --- RELATIONS ---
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
