<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class InvoiceItem extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'unit_price' => MoneyCast::class,
        'discount_percent' => 'float',
        'subtotal' => MoneyCast::class,
    ];

    protected static function booted(): void
    {
        // Fungsi pengecekan
        $ensureDraft = function (self $item) {
            $invoice = $item->invoice;
            if ($invoice && ! $invoice->isEditable()) {
                throw new Exception('Tidak bisa mengubah item pada Invoice yang sudah dikirim.');
            }
        };

        static::creating($ensureDraft);
        static::updating($ensureDraft);
        static::deleting($ensureDraft);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
