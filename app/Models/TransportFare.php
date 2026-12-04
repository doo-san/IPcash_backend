<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportFare extends Model
{
    use LogsAdminActivity;

    protected $attributes = ['is_active' => true];

    protected $fillable = ['ticket_class', 'class_label', 'zones', 'price_xof', 'is_active'];

    protected function casts(): array
    {
        return [
            'zones' => 'integer',
            'price_xof' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(TransportLine::class, 'transport_line_id');
    }
}
