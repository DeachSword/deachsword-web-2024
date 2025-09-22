<?php

namespace App\Libraries;

use Illuminate\Translation\MessageSelector;

class DsGwMessageSelector extends MessageSelector
{
    public function getPluralIndex($locale, $number)
    {
        return parent::getPluralIndex(locale_meta($locale)->laravelPlural(), $number);
    }
}