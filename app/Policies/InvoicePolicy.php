<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

final class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        $companyId = $user->currentCompany()?->id;

        return $invoice->company_id === null || $invoice->company_id === $companyId;
    }

    public function update(User $user, Invoice $invoice): bool
    {
        $companyId = $user->currentCompany()?->id;

        return ($invoice->company_id === null || $invoice->company_id === $companyId) && $invoice->isEditable();
    }

    public function finalize(User $user, Invoice $invoice): bool
    {
        $companyId = $user->currentCompany()?->id;

        return ($invoice->company_id === null || $invoice->company_id === $companyId) && $invoice->isEditable();
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        $companyId = $user->currentCompany()?->id;

        return ($invoice->company_id === null || $invoice->company_id === $companyId) && $invoice->isEditable();
    }

    public function addPayment(User $user, Invoice $invoice): bool
    {
        $companyId = $user->currentCompany()?->id;

        return ($invoice->company_id === null || $invoice->company_id === $companyId);
    }
}

