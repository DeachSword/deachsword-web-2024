<?php

namespace App\Traits;

use App\Models\DearSakura\Comment as DearSakuraComment;

trait CommentableDefaults
{
    public function comments()
    {

        return $this->morphMany(DearSakuraComment::class, 'commentable');
    }

    // title for display in comments listing
    abstract public function commentableTitle();
}
