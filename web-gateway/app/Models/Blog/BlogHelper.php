<?php

namespace App\Models\Blog;

use App\Models\Model;

class BlogHelper extends Model
{

    public static function GenerateJsonData4Js($data_name, $params = null)
    {
        $data = [
            'i18n' => [
                'comments.title' => __('common.comments.title'),
                'comments.placeholder.new' => __('common.comments.placeholder.new'),
                'comments.placeholder.reply' => __('common.comments.placeholder.reply'),
                'common.buttons.post' => __('common.buttons.post'),
                'common.buttons.reply' => __('common.buttons.reply'),
                'common.buttons.cancel' => __('common.buttons.cancel'),
                'common.buttons.edit' => __('common.buttons.edit'),
                'common.buttons.delete' => __('common.buttons.delete'),
                'comments.editor.textarea_hint._' => __('common.comments.editor.textarea_hint._'),
                'comments.editor.textarea_hint.edit' => __('common.comments.editor.textarea_hint.edit'),
                'comments.editor.textarea_hint.new' => __('common.comments.editor.textarea_hint.new'),
                'comments.editor.textarea_hint.reply' => __('common.comments.editor.textarea_hint.reply'),
                'comments.empty' => __('common.comments.empty'),
            ],
            'end_point' => [
                'comments.store' => route('blog.post.cmt.create', [
                    'postId' => ':postId'
                ])
            ],
            'config' => [],
        ];
        switch ($data_name) {
            case 'common':
                $postId = request()->route('postId');
                $data['post_info'] = null;
                if($postId != null){
                    $data['post_info'] = [
                        'id' => request()->route('postId')
                    ];
                }
                break;
            case 'backroom-post-create':
                $data['end_point']['post.store'] = route('blog.admin.posts.store', []);
                if($params != null){
                    $data['post_info'] = [
                        'id' => $params->getKey(),
                        'title' => $params->title,
                        'raw_html' => $params->body,
                    ];
                    $data['end_point']['post.update'] = route('blog.admin.posts.update', [
                        'post' => $params->getKey()
                    ]);
                }
                break;
                break;
        }
        if ($data) {
            if (isset($data['i18n'])) {
            }
            $data['common'] = [
                'account_id' => auth()->check() ? auth()->user()->accountId : -1,
            ];
        }
        return json_encode($data);
    }
}
