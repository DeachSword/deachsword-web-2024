<?php
namespace App\Models\pjsk;

use App\Models\Model;
use Illuminate\Database\Eloquent\Builder;

class PjskMstCache extends Model
{
    protected $table = 'pjsk_mst_caches';
    protected $connection = 'pjsk';
    protected $casts = [
        'data' => 'array',
    ];
    public $timestamps = true;

    public function getDataAttribute()
    {
        $data = json_decode($this->attributes['data'], true);
        $toCollect = null;
        $toCollect = function ($item) use (&$toCollect) {
            if (is_array($item)) {
                return collect($item)->map(function ($sub) use (&$toCollect) {
                    return $toCollect($sub);
                });
            }
            return $item;
        };
        return $toCollect($data);
    }

    public function scopeMaster(Builder $query, $table_name, $mst_ver = null)
    {
        $query->where([
            'name' => $table_name,
            'version' => $mst_ver,
        ]);
    }

}