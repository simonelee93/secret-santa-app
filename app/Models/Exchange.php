<?php

namespace App\Models;

use Database\Factories\ExchangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $owner_id
 * @property string $name
 * @property Carbon|null $drawn_at
 */
#[Fillable(['name', 'owner_id'])]
class Exchange extends Model
{
    /** @use HasFactory<ExchangeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['drawn_at' => 'datetime'];
    }

    /** @return HasMany<Participant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /** @return HasMany<Assignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }
}
