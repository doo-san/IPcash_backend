<?php

namespace App\Models;

use App\Enums\TransportOperator;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportLine extends Model
{
    use LogsAdminActivity;

    protected $attributes = ['is_active' => true, 'position' => 0];

    protected $fillable = ['operator', 'name', 'notice', 'position', 'is_active'];

    protected function casts(): array
    {
        return [
            'operator' => TransportOperator::class,
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function stations(): HasMany
    {
        return $this->hasMany(TransportStation::class)->orderBy('position')->orderBy('id');
    }

    public function fares(): HasMany
    {
        return $this->hasMany(TransportFare::class);
    }
}
