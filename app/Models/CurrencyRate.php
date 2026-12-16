<?php

namespace App\Models;

use Database\Factories\CurrencyRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * How many BDT one unit of a foreign currency is worth, set by the admin
 * (F3). The currency code (e.g. "USD") is the primary key, so a rate is
 * found with CurrencyRate::find('USD').
 */
#[Table(key: 'code', keyType: 'string', incrementing: false)]
#[Fillable(['code', 'rate_to_bdt'])]
class CurrencyRate extends Model
{
    /** @use HasFactory<CurrencyRateFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate_to_bdt' => 'decimal:4',
        ];
    }

    /**
     * The rate for the user's preferred currency, or null when they have
     * not chosen one or the admin has no rate for it.
     */
    public static function forUser(User $user): ?self
    {
        return $user->preferred_currency ? static::find($user->preferred_currency) : null;
    }

    /**
     * Turn an amount in BDT into this currency, rounded to 2 decimals.
     */
    public function convertFromBdt(float|string $amount): float
    {
        return round((float) $amount / (float) $this->rate_to_bdt, 2);
    }
}
