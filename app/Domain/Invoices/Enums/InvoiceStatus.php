<?php

declare(strict_types=1);

namespace App\Domain\Invoices\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum InvoiceStatus: string implements HasLabel, HasColor
{
    case Draft = 'Draft';
    case Sent = 'Sent';
    case Paid = 'Paid';
    case Overdue = 'Overdue';
    case Void = 'Void';

    public function getLabel(): ?string
    {
        return $this->name;
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Sent => 'warning',
            self::Paid => 'success',
            self::Overdue => 'danger',
            self::Void => 'danger',
        };
    }
}
