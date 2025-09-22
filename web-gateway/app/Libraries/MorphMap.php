<?php

namespace App\Libraries;

//use App\Models\BeatmapDiscussion;
//use App\Models\BeatmapDiscussionPost;
//use App\Models\Beatmapset;
//use App\Models\Build;
//use App\Models\Chat\Channel;

use App\Models\Blog\Post;
use App\Models\Comment;
use App\Models\pjsk\EventRanking;
use App\Models\pjsk\PjskUser;
use App\Models\User;

class MorphMap
{
    const MAP = [
        Comment::class => 'comment',
        
        User::class => 'user',
        Post::class => 'blog-post',
        PjskUser::class => 'prsk-profile',
        EventRanking::class => 'prsk-event',
    ];

    public static function getType($class)
    {
        if (is_object($class)) {
            $class = get_class($class);
        }

        return static::MAP[$class] ?? null;
    }

    public static function getClass($type)
    {
        return static::flippedMap()[$type] ?? null;
    }

    public static function flippedMap()
    {
        static $ret;

        return $ret ??= array_flip(static::MAP);
    }
}