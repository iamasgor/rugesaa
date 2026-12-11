<?php

namespace App\Models;

use Database\Factories\BatchRepresentativeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A contact person for one passing year (batch), listed on the public Representatives page.
 *
 * @property int $id
 * @property string $name
 * @property int $passing_year
 * @property string $phone
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'passing_year', 'phone'])]
class BatchRepresentative extends Model
{
    /** @use HasFactory<BatchRepresentativeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'passing_year' => 'integer',
        ];
    }

    /**
     * Newest batch first, then by name.
     *
     * @param  Builder<BatchRepresentative>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByDesc('passing_year')->orderBy('name');
    }

    /**
     * Match a mobile number however it was typed: only the digits are compared, without the 88 country code.
     *
     * @param  Builder<BatchRepresentative>  $query
     */
    public function scopeWherePhoneMatches(Builder $query, string $phone): void
    {
        $digits = (string) preg_replace('/\D+/', '', $phone);
        $digits = (string) preg_replace('/^(00)?88(?=01)/', '', $digits);

        if ($digits === '') {
            return;
        }

        $query->whereRaw("replace(replace(replace(phone, ' ', ''), '-', ''), '+', '') like ?", ['%'.$digits.'%']);
    }

    /**
     * The number for a tel: link.
     */
    public function telHref(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', $this->phone);
    }
}
