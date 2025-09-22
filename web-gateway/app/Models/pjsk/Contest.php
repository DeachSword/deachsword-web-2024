<?php

namespace App\Models\pjsk;

use App\Models\Model;

class Contest extends Model
{
    protected $connection = 'pjsk';

    public $timestamps = false;

    protected $casts = [
        'is_public' => 'boolean',
    ];

    protected $with = ['stages'];

    /**
     * Get all of the contest's stages.
     */
    public function stages()
    {
        return $this->hasMany('App\Models\pjsk\ContestStage');
    }
}
