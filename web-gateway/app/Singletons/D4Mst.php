<?php

namespace App\Singletons;

use App\Traits\Memoizes;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4MstTable;

class D4Mst
{
    use Memoizes;

    function byName(string $mstName, $region = null)
    {
        $cache_key = __FUNCTION__.":{$region}_{$mstName}";
        return $this->memoize($cache_key, fn () => $this->fetch($mstName, $region));
    }

    function fetch(string $mstName, $region = null)
    {
        $region = D4Helpers::GetRegionType($region);
        $table = D4MstTable::where([
            'region' => $region,
            'name' => $mstName,
        ]);
        $table->orderByDesc('revision');
        $table->limit(1);
        $table = $table->first();
        if($table) {
            return [collect($table->data), $table];
        }
        return [collect([]), -1];
    }
}