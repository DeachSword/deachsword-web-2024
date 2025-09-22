<?php

return [
    'welcome' => 'Welcome to our application!',

    // Nav
    'nav--home' => 'Home',
    'nav--gvg-ranking' => 'GRAN COLOSSEUM',
    'nav--card' => 'Cards',
    'nav--chara' => 'Characters',
    'nav--item' => 'Item',
    'nav--gacha' => 'Grimoires',
    'nav--event' => 'Event',
    'nav--quest' => 'Quest',
    'nav--medatrade' => 'Medals',
    'nav--lifetime' => 'LifeTime',

    // GvG
    'gvg-page--title' => 'GRAN COLOSSEUM',
    'gvg-page--title-th' => ':eventIdth GRAN COLOSSEUM [:type]',
    'gvg-page--info-view--title' => ':eventIdth GvG Info',
    'gvg-page--info-view--notice-title' => 'Apply.T',
    'gvg-page--info-view--selection-title' => 'Battle.T',
    'gvg-page--info-view--dispRanking-title' => 'RankingDisp.T',
    'gvg-page--info-view--ultimateBattle-title' => 'FinalBattle.T',
    'gvg-page--info-view--extra-foter' => 'This is the predicted date, which may be different from the actual.',
    'gvg-rankings--guild--no-data' => 'No Data',
    'gvg-rankings--nav-newer' => 'Next Session',
    'gvg-rankings--nav-older' => 'Prev Session',
    'gvg-rankings--view-tab--heads' => [
        'name' => 'Guild Name',
        'pt' => 'Lifeforce',
        'rk' => 'Ranking',
        'time-team' => 'Time Slots',
        'league' => 'Leagues',
    ],
    'gvg-rankings--view-status' => [
        'nil' => 'Waiting...',
        'waiting' => 'Fetching data...',
        'no-data' => 'There is currently no ranking data.',
        'failed' => 'Oops! Looks like something went wrong! Try reporting to admin?',
        'title' => 'A total of :len guilds participated in this Gran Colosseum.',
        'unknown' => 'Unknown error!',
    ],
    'gvg-rankings--dear-sakura--desc' => 'Verification required!<br />Please go to <a href="https://dearsakura.deachsword.com/create">DearSakura</a> to create a message be related to SINOALICE, and add the "sinoalice" tag to complete verification.<br />※The tags need "sinoalice", and the message must be related to SINOALICE.',

    // Character
    'character-list--title' => '角色列表',
    'character-detail--title' => 'Chara Detail',
    'character-detail--not-found' => 'Unknown character',
    'character-detail--ability-lv' => 'Lv',
    'character-detail--ability-type' => 'Type',
    'character-detail--ability-info' => 'Info',
    'character-detail--story' => 'Story',
    'character-detail--clean-story' => 'Clean Story',
    'character-detail--need-fav' => 'Favorite character',
    'character-detail--tip--chara-img-is-show' => 'If the picture cannot be displayed/the character is abnormal, please report to the Facebook page.',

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
