<?php

namespace App\Models\pjsk\PackFormatters;

class MasterVirtualLiveInformationFormatter extends AbstractMasterFormatter
{
    public static $FORMATTER = [
        [0, 'virtualLiveId'],
        [1, 'summary'],
        [2, 'description'],
    ];
}
