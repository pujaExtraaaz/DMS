<?php

namespace App\Domains\Service\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicePmChecklist extends Model
{
    protected $fillable = [
        'service_ticket_id',
        'checklist_item',
        'is_ok',
        'remarks',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_ok' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(ServiceTicket::class, 'service_ticket_id');
    }
}
