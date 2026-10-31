<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

final class ProductPolicy
{
    public function view(User $user, Product $product): bool
    {
        $companyId = $user->currentCompany()?->id;

        return $product->company_id === null || $product->company_id === $companyId;
    }

    public function update(User $user, Product $product): bool
    {
        $companyId = $user->currentCompany()?->id;

        return $product->company_id === null || $product->company_id === $companyId;
    }

    public function delete(User $user, Product $product): bool
    {
        $companyId = $user->currentCompany()?->id;

        return $product->company_id === null || $product->company_id === $companyId;
    }
}

