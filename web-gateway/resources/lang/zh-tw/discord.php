<?php

return [
    'd4dj' => [
        'event_ranking' => [
            'update' => [
                'title' => '活動排名更新',
                'first_time' => [
                    'title' => '首次排名!',
                    'rank' => '你的排名被登記為 :rank',
                    'point' => '你目前擁有 :point 積分, 繼續加油!',
                ],
                'stay' => [
                    'title' => '排名沒有變化...',
                    'rank' => '排名依然為 :rank',
                ],
                'new' => [
                    'title' => '新排名!',
                    'rank_form_old' => [
                        "rank" => "你的排名從 :old_rank → :rank (:diff)",
                        'up' => [
                            'rank_changed' => '太棒了! 你把 :username 一腳踢下 :rank 的寶位!',
                        ],
                        'down' => [
                            'rank_changed' => 'ㄨㄚˊ 糟了個糕, 你失去了 :old_rank 頭銜, 現在你只能在 :rank 瑟瑟發抖 QAQ',
                        ],
                    ],
                    'rank' => '現階段排名為 :rank',
                    'rank_changed' => '成功掠奪了 :username 的 :rank 寶位!',
                ],
                'point' => '你目前擁有 :point 積分',
                'point_changed' => '在 :start_time 至 :end_time 這段期間, 你努力掙取了 :point 積分, 繼續加油!',
            ],
        ],
    ],
];
