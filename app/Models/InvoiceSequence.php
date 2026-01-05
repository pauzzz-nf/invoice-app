<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class InvoiceSequence extends Model
{
    protected $primaryKey = 'year';
    public $incrementing = false;
    protected $guarded = [];
}
