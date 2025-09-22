<?php

return [
    'd4dj' => [
        'event_ranking' => [
            'update' => [
                'title' => 'Event Ranking Update',
                'first_time' => [
                    'title' => 'First Ranking!',
                    'rank' => 'Your rank has been recorded as :rank',
                    'point' => 'You currently have :point points, keep it up!',
                ],
                'stay' => [
                    'title' => 'No Change in Ranking...',
                    'rank' => 'Your rank remains at :rank',
                ],
                'new' => [
                    'title' => 'New Ranking!',
                    'rank_form_old' => [
                        "rank" => "Your rank changed from :old_rank → :rank (:diff)",
                        'up' => [
                            'rank_changed' => 'Awesome! You kicked :username off the :rank throne!',
                        ],
                        'down' => [
                            'rank_changed' => 'Oh no, you lost your :old_rank title and now you can only tremble at :rank QAQ',
                        ],
                    ],
                    'rank' => 'Current rank is :rank',
                    'rank_changed' => 'Successfully took :username\'s :rank throne!',
                ],
                'point' => 'You currently have :point points',
                'point_changed' => 'From :start_time to :end_time, you earned :point points, keep it up!',
            ],
        ],
    ],
];
