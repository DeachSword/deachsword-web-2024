<?php

namespace App\Models\pjsk\PackFormatters;

class MasterActionSetFormatter extends AbstractMasterFormatter
{
    public static $FORMATTER = [
        [0, 'id'],
        [1, 'areaId'],
        [2, 'actionSetType'],
        [3, 'isNextGrade'],
        [4, 'scenarioId'],
        [5, 'scriptId'],
        [6, 'characterIds'],
        [7, 'archiveDisplayType'],
        [8, 'archivePublishedAt'],
        [9, 'releaseConditionId'],
    ];
}
