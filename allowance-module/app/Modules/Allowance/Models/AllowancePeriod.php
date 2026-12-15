<?php

namespace App\Modules\Allowance\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AllowancePeriod extends Model
{
    public const DRAFT = 'draft';

    public const FINAL = 'final';

    protected $table = 'allowance_periods';

    protected $fillable = ['start_date', 'end_date', 'year', 'month'];

    protected $appends = ['label'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'finalized_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(AllowanceItem::class);
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'finalized_by');
    }

    public function isFinal(): bool
    {
        return $this->status === self::FINAL;
    }

    /** @return array{0: CarbonInterface, 1: CarbonInterface} [tanggal mulai, tanggal akhir] periode */
    public function range(): array
    {
        return [
            $this->start_date->copy()->startOfDay(),
            $this->end_date->copy()->endOfDay(),
        ];
    }

    public function getLabelAttribute(): string
    {
        return $this->start_date->locale('id')->translatedFormat('j M Y')
            .' - '.$this->end_date->locale('id')->translatedFormat('j M Y');
    }
}
