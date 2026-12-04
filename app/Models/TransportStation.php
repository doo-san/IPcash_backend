<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportStation extends Model
{
    use LogsAdminActivity;

    protected $attributes = ['is_active' => true, 'zone' => 1, 'position' => 0];

    protected $fillable = ['name', 'zone', 'position', 'is_active'];

    protected function casts(): array
    {
        return [
            'zone' => 'integer',
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(TransportLine::class, 'transport_line_id');
    }
}
