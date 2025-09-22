<?php

namespace App\Models\Blog;

use App\Models\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Libraries\Commentable;
use App\Models\DearSakura\Comment;
use App\Traits\CommentableDefaults;

class Post extends Model implements Commentable
{
    use SoftDeletes;

    protected $connection = 'blog';

    protected $casts = [
        'pinned' => 'bool'
    ];

    public function cover()
    {
        return base_url() . "/web/img/cover.webp";
    }

    public function url()
    {
        return route("blog.post.postById", ['postId' => $this->id]);
    }

    public function edit_url()
    {
        return route("blog.admin.posts.edit", ['post' => $this->id]);
    }

    public function getDescAttribute()
    {
        $content = html_entity_decode($this->body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $content = strip_tags($content);
        $content = preg_replace('/\s+/', ' ', $content);
        $content = trim($content); 
        $content = str_replace('View post on imgur.com', '', $content);
        $content_max = 100;
        if (mb_strlen($content, 'UTF-8') <= $content_max) {
            return $content;
        }
        return mb_strcut($content, 0, $content_max, 'UTF-8') . "...";
    }

    public function commentableTitle()
    {
        return "blog-post";
    }

    public function commentableId()
    {
        return $this->id;
    }
    
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
