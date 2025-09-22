<?php

return [
    'd4dj' => [
        'event_ranking' => [
            'update' => [
                'title' => 'イベントランキング更新',
                'first_time' => [
                    'title' => '初めてのランキング！',
                    'rank' => 'あなたのランキングは :rank に登録されました',
                    'point' => '現在のポイントは :point です。がんばってください！',
                ],
                'stay' => [
                    'title' => 'ランキングはまだ変化なし...',
                    'rank' => 'ランキングはまだ :rank です',
                ],
                'new' => [
                    'title' => '新しいランキング！',
                    'rank_form_old' => [
                        "rank" => "あなたのランキングは :old_rank から :rank に変わりました（:diff）",
                        'up' => [
                            'rank_changed' => 'すごい！  :username を :rank に追い越しました！',
                        ],
                        'down' => [
                            'rank_changed' => ':old_rank の座を失い、現在 :rank です...',
                        ],
                    ],
                    'rank' => '現在のランキングは :rank です',
                    'rank_changed' => ':username の :rank の座を奪いました！',
                ],
                'point' => '現在のポイントは :point です',
                'point_changed' => ':start_time から :end_time の間に :point ポイントを獲得しました。がんばってください！',
            ],
        ],
    ],
];
