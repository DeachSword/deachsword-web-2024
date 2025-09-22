<?php

return [
    'welcome' => 'Welcome to our application!',

    // Nav
    'nav--home' => 'Home',
    'nav--gvg-ranking' => 'グランコロシアム',
    'nav--card' => '装備',
    'nav--chara' => 'ジョブ',
    'nav--item' => 'Item',
    'nav--gacha' => 'ガチャ',
    'nav--event' => 'イベント',
    'nav--quest' => 'モノガタリ',
    'nav--medatrade' => '交換所',
    'nav--lifetime' => 'LifeTime',

    // GvG
    'gvg-page--title' => 'グランコロシアム',
    'gvg-page--title-th' => ':eventIdth グランコロシアム [:type]',
    'gvg-page--info-view--title' => ':eventIdth GvG Info',
    'gvg-page--info-view--notice-title' => 'Apply.T',
    'gvg-page--info-view--selection-title' => 'Battle.T',
    'gvg-page--info-view--dispRanking-title' => 'RankingDisp.T',
    'gvg-page--info-view--ultimateBattle-title' => 'FinalBattle.T',
    'gvg-page--info-view--extra-foter' => 'This is the predicted date, which may be different from the actual.',
    'gvg-rankings--guild--no-data' => '記録なし',
    'gvg-rankings--nav-newer' => '次のシーズン',
    'gvg-rankings--nav-older' => '前のシーズン',
    'gvg-rankings--view-tab--heads' => [
        'name' => 'ギルド名',
        'pt' => 'グランpt',
        'rk' => 'ランキング',
        'time-team' => '時間帯',
        'league' => 'リーグ',
    ],
    'gvg-rankings--view-status' => [
        'nil' => '等待中...',
        'waiting' => '正在獲取資料...',
        'no-data' => '當前沒有任何排名資訊',
        'failed' => 'Oops! 看起來某些地方出錯了! 嘗試回報給管理員?',
        'title' => '共計 :len 個公會參與此次活動',
        'unknown' => '無法獲取資料!',
    ],
    'gvg-rankings--dear-sakura--desc' => '人間による認証が必要です!<br /><a href="https://dearsakura.deachsword.com/create">DearSakura</a>に投稿してください。投稿内容はSINoALICEに関連する必要があります。さらに、「sinoalice」タグも追加する必要があります。<br />※タグには「sinoalice」が必要で、メッセージは SINOALICE に関連している必要があります。',

    // Character
    'character-list--title' => '角色列表',
    'character-detail--title' => 'キャラクター詳細',
    'character-detail--not-found' => '未知のキャラクター',
    'character-detail--ability-lv' => 'Lv',
    'character-detail--ability-type' => 'タイプ',
    'character-detail--ability-info' => 'Info',
    'character-detail--story' => '物語',
    'character-detail--clean-story' => 'クリア物語',
    'character-detail--need-fav' => 'キャラクターをお気に入りに',
    'character-detail--tip--chara-img-is-show' => '写真が表示できない/キャラクターが異常な場合はFacebookページまでご報告ください。',

    // Card
    'card-list--card-type' => [
        'atk' => '物攻',
        'atk_m' => '魔攻',
        'def' => '物防',
        'def_m' => '魔防',
        'total_power' => '綜合值',
        'merge_exp' => 'Exp',
        'skill_exp' => 'S.Exp',
        'sell_price' => '售價',
        'type' => '類型',
        'description' => '說明',
    ],
    'card-list--filter' => [
        'card-type' => '類型',
        'card-rarity' => '稀有度',
    ],
    'card-detail--quest_skill' => '物語技能',
    'card-detail--front_skill' => '競技場技能',
    'card-detail--auto_skill' => '被動技能',
    'card-detail--lead-time' => '準備時間',
    'card-detail--duration' => '效果時間',
    'card-detail--protector_skill' => '裝備技能',
    'card-detail--set_effect' => '套裝效果',
    'card-detail--evo-item--num' => '必要數量',
    'card-detail--evo-item--info' => '進化素材',
    'card-detail--evo-item--money' => '所需金幣',

    // Common
    'character-ability-skill-type' => [
        'common' => "共通",
        'job' => "ジョブ",
        'support' => "サポート(A)",
        'support2' => "サポート(B)",
    ],
];
