<?php

namespace App\Models\pjsk\PackFormatters;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class SekaiPackHelper
{
    const VERSION = "v1.0.13";

    const MAP_FORMATTERS = [
        'MasterMusicFormatter' => MasterMusicFormatter::class,
        'MusicCategorieFormatter' => MusicCategorieFormatter::class,
        'MasterTranslateMusicInfoFormatter' => MasterTranslateMusicInfoFormatter::class,
        'MasterVirtualLiveFormatter' => MasterVirtualLiveFormatter::class,
        'MasterVirtualLiveSetlistFormatter' => MasterVirtualLiveSetlistFormatter::class,
        'MasterVirtualLiveScheduleFormatter' => MasterVirtualLiveScheduleFormatter::class,
        'MasterVirtualLiveBeginnerScheduleFormatter' => MasterVirtualLiveBeginnerScheduleFormatter::class,
        'MasterVirtualLiveCharacterFormatter' => MasterVirtualLiveCharacterFormatter::class,
        'MasterVirtualLiveRewardFormatter' => MasterVirtualLiveRewardFormatter::class,
        'VirtualLiveWaitingRoomFormatter' => VirtualLiveWaitingRoomFormatter::class,
        'MasterVirtualItemFormatter' => MasterVirtualItemFormatter::class,
        'MasterVirtualLiveAppealFormatter' => MasterVirtualLiveAppealFormatter::class,
        'MasterVirtualLiveBackgroundMusicFormatter' => MasterVirtualLiveBackgroundMusicFormatter::class,
        'MasterVirtualLiveInformationFormatter' => MasterVirtualLiveInformationFormatter::class,
        'MasterMusicDifficultyFormatter' => MasterMusicDifficultyFormatter::class,
        'MasterShopItemFormatter' => MasterShopItemFormatter::class,
        'MasterShopItemCostFormatter' => MasterShopItemCostFormatter::class,
        'UserResourceFormatter' => UserResourceFormatter::class,
        'MasterMusicTagFormatter' => MasterMusicTagFormatter::class,
        'EventRankingRewardRangeFormatter' => EventRankingRewardRangeFormatter::class,
        'EventRankingRewardFormatter' => EventRankingRewardFormatter::class,
        'MasterEventFormatter' => MasterEventFormatter::class, # 1.0.4
        'MasterHonorFormatter' => MasterHonorFormatter::class,
        'MasterHonorLevelFormatter' => MasterHonorLevelFormatter::class, # 1.0.5
        'MasterBondsHonorFormatter' => MasterBondsHonorFormatter::class,
        'MasterBondsHonorLevelFormatter' => MasterBondsHonorLevelFormatter::class, # 1.0.6
        'MasterGachaCardRarityRateFormatter' => MasterGachaCardRarityRateFormatter::class,
        'MasterGachaDetailFormatter' => MasterGachaDetailFormatter::class,
        'MasterGachaBehaviorFormatter' => MasterGachaBehaviorFormatter::class,
        'MasterGachaPickupFormatter' => MasterGachaPickupFormatter::class,
        'MasterGachaInformationFormatter' => MasterGachaInformationFormatter::class,
        'MasterGachaFormatter' => MasterGachaFormatter::class, # 1.0.7
        'MasterEventDeckBonusFormatter' => MasterEventDeckBonusFormatter::class, # 1.0.8
        'MasterCardParametersFormatter' => MasterCardParametersFormatter::class,
        'MasterSpecialTrainingCostFormatter' => MasterSpecialTrainingCostFormatter::class,
        'MasterMasterLessonAchieveResource' => MasterMasterLessonAchieveResource::class,
        'MasterCardFormatter' => MasterCardFormatter::class, # 1.0.9
        'MasterStampFormatter' => MasterStampFormatter::class, # 1.0.10
        'MasterAreaItemLevelFormatter' => MasterAreaItemLevelFormatter::class, # 1.0.11
        'MasterActionSetFormatter' => MasterActionSetFormatter::class # 1.0.12
        // FIX: v5.2.0.  # 1.0.13
    ];

    public static function getFormatterByName(string $name)
    {
        $formatter = self::MAP_FORMATTERS[$name] ?? null;
        if (!is_subclass_of($formatter, AbstractMasterFormatter::class)) {
            throw new \InvalidArgumentException("Invalid formatter: $name");
        }

        return new $formatter;
    }

    public static function serializeDatas(array|Collection|null $data, AbstractMasterFormatter $formatter)
    {
        $res = [];
        foreach ($data as $key => $value) {
            $res[$key] = self::serializeData($value, $formatter);
        }
        return collect($res);
        return $data->map(function ($item) use ($formatter) {
            return self::serializeData($item, $formatter);
        });
    }

    public static function serializeData(array $data, AbstractMasterFormatter $formatter)
    {
        // V3
        $fheads = $formatter->headers();
        return $fheads->mapWithKeys(function ($item) use ($data) {
            $_data = $data[$item[0]] ?? null;
            if (isset($item[2])) {
                if (is_array($item[2])) {
                    $_data = self::serializeDatas($_data, $item[2][0]);
                } else {
                    $_data = self::serializeData($_data, $item[2]);
                }

            }
            return [$item[1] => $_data];
        });

        // V1
        return collect($formatter::FORMATTER)->mapWithKeys(function ($item) use ($data) {
            $_data = $data[$item[0]] ?? null;
            if (isset($item[2])) {
                if (is_array($item[2])) {
                    $_formatter = self::getFormatterByName($item[2][0]);
                    $_data = self::serializeDatas(collect($_data), $_formatter);
                } else {
                    $_formatter = self::getFormatterByName($item[2]);
                    $_data = self::serializeData($_data, $_formatter);
                }

            }
            return [$item[1] => $_data];
        });
    }

    public static function serializeDataByName(Collection $data, string $formatter_name)
    {
        $formatter = self::test_run_time('formatter', fn() => self::getFormatterByName($formatter_name));
        if ($formatter != null) {
            return self::test_run_time('serializeDatas', fn() => self::serializeDatas($data, $formatter));
        }
        return [];
    }

    public static function test_run_time($name, callable $callback) {
        $t1 = microtime(true);
        $_ = $callback();
        $t2 = microtime(true);
        Log::channel("stderr")->debug("[SekaiPackHelper] /--" . $name . " - [TIME:  ". ($t2 - $t1));
        return $_;
    }
}
