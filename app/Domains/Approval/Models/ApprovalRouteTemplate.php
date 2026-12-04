<?php

namespace App\Domains\Approval\Models;

use App\Domains\Organization\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalRouteTemplate extends Model
{
    protected $fillable = [
        'name',
        'form_type',
        'company_id',
        'department_id',
        'allow_self_approve',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'allow_self_approve' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(ApprovalRouteStage::class)->orderBy('sequence');
    }

    public function instances(): HasMany
    {
        return $this->hasMany(ApprovalInstance::class);
    }
}
