<?php

return [
    'msg-need_login' => "You need to loggin to continue accessing this contents",
    'time.remaining' => 'Time Remaining',
    'countdown' => [
        'days' => 'days',
        'hours' => 'hours',
        'minutes' => 'minutes',
        'seconds' => 'seconds',
    ],
    'pagination' => [
        'previous' => 'Prev',
        'next' => 'Next',
    ],
    'comments' => [
        'title' => '留言',
        'placeholder' => [
            'new' => '在此輸入新留言',
            'reply' => '在此輸入回覆內容',
        ],
        'editor' => [
            'textarea_hint' => [
                '_' => '按下 Enter :action. 如果要換行請下 shift+enter 。',
                'edit' => '保存',
                'new' => '發布',
                'reply' => '回覆',
            ],
        ],
        'empty' => '還沒有任何留言',
        'guest_button' => [
            'new' => '登入以留言',
            'reply' => '登入以回覆',
        ],
    ],
    'buttons' => [
        'post' => '發表',
        'reply' => '回覆',
        'cancel' => '取消',
        'edit' => '編輯',
        'delete' => '刪除',
    ],
    'authorization' => [
        'comment' => [
            'store' => [
                'disabled' => '需要登入後才可留言',
            ],
        ],
    ],
    'errors' => [
        '400' => [
            'error' => '請求參數無效',
            'description' => '',
        ],
        '404' => [
            'error' => '無法找到網頁',
            'description' => "很抱歉，您訪問的頁面不存在...",
        ],
        '403' => [
            'error' => "沒有權限",
            'description' => '沒有權限訪問該頁面。',
        ],
        '401' => [
            'error' => "沒有權限",
            'description' => '沒有權限訪問該頁面。',
        ],
        '405' => [
            'error' => '無法找到網頁',
            'description' => "很抱歉，您訪問的頁面不存在...",
        ],
        '422' => [
            'error' => '請求參數無效',
            'description' => '',
        ],
        '429' => [
            'error' => '已達速率限制',
            'description' => '',
        ],
        '500' => [
            'error' => '糟糕，伺服器崩潰了',
            'description' => "我們會自動回報任何一個錯誤，請返回到上一個頁面。",
        ],
        'fatal' => [
            'error' => '噢不！出大問題了！（嚴重錯誤）;_;',
            'description' => "我們會自動回報任何一個錯誤，請返回到上一個頁面。",
        ],
        '503' => [
            'error' => '啊...伺服器正在維護中',
            'description' => "每次維護需要5秒到10分鐘的時間。如果維護時間太長，查看 :link 以取得更多資訊。",
            'link' => [
                'text' => '',
                'href' => '',
            ],
        ],
    ],
];
