<?php

namespace App\Models\pjsk\PackFormatters;

class MasterAreaItemLevelFormatter extends AbstractMasterFormatter
{
    public static $FORMATTER = [
        [0, 'areaItemId'],
        [1, 'level'],
        [2, 'targetUnit'],
        [3, 'targetCardAttr'],
        [4, 'targetGameCharacterId'],
        [5, 'power1BonusRate'],
        [6, 'power1AllMatchBonusRate'],
        [7, 'power2BonusRate'],
        [8, 'power2AllMatchBonusRate'],
        [9, 'power3BonusRate'],
        [10, 'power3AllMatchBonusRate'],
        [11, 'sentence'],
    ];
}
