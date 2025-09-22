<?php

namespace App\Models\pjsk;

use App\Models\Model;
use Illuminate\Support\Carbon;

class SekaiAnnounce extends Model
{
    protected $connection = 'pjsk';

    protected $casts = [
        'is_public' => 'boolean',
    ];
    protected $visible = ['id', 'title', 'message', 'updated_at'];

    public function scopeAvailable($query)
    {
        $now = Carbon::now();
        $query->where("is_public", 1)
            ->where(function ($subQuery) use ($now) {
                $subQuery->where(function ($q) use ($now) {
                    // 情況1: start_at 和 end_at 都為空 - 永久有效
                    $q->whereNull('start_at')->whereNull('end_at');
                })
                    ->orWhere(function ($q) use ($now) {
                        // 情況2: start_at 為空，end_at 不為空 - 在 end_at 前有效
                        $q->whereNull('start_at')
                            ->whereNotNull('end_at')
                            ->where('end_at', '>=', $now);
                    })
                    ->orWhere(function ($q) use ($now) {
                        // 情況3: start_at 不為空，end_at 為空 - 在 start_at 後有效
                        $q->whereNotNull('start_at')
                            ->whereNull('end_at')
                            ->where('start_at', '<=', $now);
                    })
                    ->orWhere(function ($q) use ($now) {
                        // 情況4: start_at 和 end_at 都不為空 - 在時間區間內有效
                        $q->whereNotNull('start_at')
                            ->whereNotNull('end_at')
                            ->where('start_at', '<=', $now)
                            ->where('end_at', '>=', $now);
                    });
            });
    }
}
