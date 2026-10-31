<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function companies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Company::class);
    }

    public function currentCompany(): ?Company
    {
        $companyId = session('current_company_id');
        if ($companyId) {
            $company = $this->companies()->find($companyId);
            if ($company) {
                return $company;
            }
        }

        $first = $this->companies()->first();
        if ($first) {
            session(['current_company_id' => $first->id]);
            return $first;
        }

        // Auto-create default company for user if none exists
        $newCompany = $this->companies()->create([
            'name' => $this->name . ' Enterprise',
            'email' => $this->email,
            'invoice_prefix' => 'INV',
            'default_tax_rate' => 11.00,
        ]);
        session(['current_company_id' => $newCompany->id]);
        return $newCompany;
    }
}
