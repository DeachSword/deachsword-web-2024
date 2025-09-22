<?php
namespace App\Models\pjsk;

use App\Models\LazyData;
use App\Models\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class PjskMstCacheV2 extends Model
{
    protected $table = 'pjsk_mst_caches_v2';
    protected $connection = 'pjsk';
    protected $casts = [
        'data' => 'array',
    ];
    public $timestamps = true;

    public function getDataAttribute()
    {
        $data = json_decode($this->attributes['data'], true);
        $toCollect = null;
        $self = $this;
        $toCollect = function ($item) use (&$toCollect, $self) {
            if (is_array($item)) {
                if (isset($item['type']) && isset($item['idx']) && $item['type'] === 'nested') {
                    return new LazyData(function () use ($self, $item) {
                        return static::where('parent_id', $self->attributes['id'])
                            ->where('name', $self->attributes['name'])
                            ->where('version', $self->attributes['version'])
                            ->where('parent_idx', $item['idx'])
                            ->first()
                            ->data;
                    });
                } else {
                    return collect($item)->map(function ($sub) use (&$toCollect) {
                        return $toCollect($sub);
                    });
                }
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
        ])->whereNull('parent_id');
    }

    public static function flattenForInsertWithUuid($data, $base = [], $parentId = null, $parentIdx = null, &$hashed_recodes = [])
    {
        $id = (string) Str::uuid();
        $flat = [];
        $nested = [];
        $idx = 0;
        foreach ($data as $k => $v) {
            if (is_array($v) || $v instanceof \Illuminate\Support\Collection) {
                $_idx = $idx++;
                $nested[$_idx] = $v;
                $flat[$k] = ['idx' => $_idx, 'type' => 'nested'];
            } else {
                $flat[$k] = $v;
            }
        }
        $record = array_merge($base, [
            'id' => $id,
            'parent_id' => $parentId,
            'parent_idx' => null,
            'data' => json_encode($flat),
        ]);
        if ($record['parent_id'] != null) {
            $record['key_id'] = null;
            $record['data_id'] = null;
        }
        if ($parentIdx !== null) {
            $record["parent_idx"] = $parentIdx;
        }

        $hashed_data = md5($record['data']);
        $records = [];
        if (isset($hashed_recodes[$hashed_data])) {
            $id = $hashed_recodes[$hashed_data];
        } else {
            $hashed_recodes[$hashed_data] = $record['id'];
            $records = [$record];
        }

        foreach ($nested as $k => $arr) {
            $records = array_merge($records, self::flattenForInsertWithUuid($arr, $base, $id, $k, $hashed_recodes));
        }
        return $records;
    }

    /**
     * Override the save method to handle flat and nested data.
     */
    public function save(array $options = [])
    {
        $data = $this->data;

        $flat = [];
        $nested = [];

        foreach ($data as $k => $v) {
            if (is_array($v) || $v instanceof \Illuminate\Support\Collection) {
                $nested[$k] = $v;

                // flag
                $flat[$k] = [
                    "key" => $k,
                    "type" => "nested",
                ];
            } else {
                $flat[$k] = $v;
            }
        }
        // 只存一級陣列
        $this->data = $flat;
        parent::save($options);

        if (!empty($nested)) {
            foreach ($nested as $k => $arr) {
                $child = new static();
                $child->name = $this->name;
                $child->version = $this->version;
                $child->cache_version = $this->cache_version;
                $child->data = $arr;
                $child->parent_id = $this->id; // 需確保 parent_id 欄位存在
                $child->save();
            }
        }
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }
}
