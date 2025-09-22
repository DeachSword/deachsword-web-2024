<?php

namespace App\Models;

class Rollout extends Model
{
    protected $fillable = ['feature', 'enabled', 'percentage', 'users'];
    protected $casts = [
        'users' => 'array',
        'ranges' => 'array',
    ];

    public static function isFeatureEnabled($feature, $userId = null)
    {
        $rollout = self::where('feature', $feature)->first();
        if (!$rollout) {
            return false;
        }

        if ($rollout->enabled) {
            return true;
        }

        if ($userId == null) {
            $user = user();
            if ($user) {
                $userId = $user->id;

                if ($feature == "2025-07_pjsk_areas") {
                    if ($user->prskUser != null) {
                        return true;
                    }
                }
            }
        }
        $userHash = crc32($userId . $feature) % 100;

        // 指定用戶
        if ($userId && is_array($rollout->users) && in_array($userId, $rollout->users)) {
            return true;
        }

        // 區間判斷
        if ($userId && !empty($rollout->ranges)) {
            foreach ($rollout->ranges as $range) {
                if ($userHash >= $range['start'] && $userHash <= $range['end']) {
                    return true;
                }
            }
            return false;
        }

        // 百分比分流
        if ($userId && $rollout->percentage > 0) {
            return ($userHash) < $rollout->percentage;
        }

        return false;
    }
}
