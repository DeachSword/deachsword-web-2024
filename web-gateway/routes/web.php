<?php

use App\Http\Middleware\ThrottleRequests;
use App\Jobs\PushDC;
use App\Models\SINoALICE\MstTable;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
 */

 $DB_GROUP = function () {
    Route::group([
        'as' => '.sinoalice',
        'prefix' => 'sinoalice',
    ], function () {
        $optionalLanguageRoutes = function () {
            Route::group([
                'as' => 'chara.',
                'prefix' => '/chara',
                'where' => ['region' => 'jp'],
            ], function () {
                Route::get('/list', [App\Http\Controllers\Web\DB\SOA\CharacterController::class, "list"])->name('list');
                Route::get('/{charaId}/detail', [App\Http\Controllers\Web\DB\SOA\CharacterController::class, "detail"])->name('detail')->where('charaId', '[0-9]+');
                Route::post('/{charaId}/favorite', [App\Http\Controllers\Web\DB\SOA\CharacterController::class, "favorite"])->name('favorite')->where('charaId', '[0-9]+');
            });

            Route::group([
                'as' => 'card.',
                'prefix' => '/card',
                'where' => ['region' => 'jp'],
            ], function () {
                Route::get('/list', [App\Http\Controllers\Web\DB\SOA\CardsController::class, "list"])->name('list');
                Route::get('/{cardUniqueId}/detail', [App\Http\Controllers\Web\DB\SOA\CardsController::class, "detail"])->name('detail')->where('cardUniqueId', '[0-9]+');
            });

            Route::group([
                'as' => 'quest.',
                'prefix' => '/quest',
                'where' => ['region' => 'jp'],
            ], function () {
                Route::get('/areas', [App\Http\Controllers\Web\DB\SOA\AliceQuestController::class, "areas"])->name('areas');
                Route::get('/area/{questMapMstId}', [App\Http\Controllers\Web\DB\SOA\AliceQuestController::class, "area"])->name('area')->where('questMapMstId', '[0-9]+');
            });

            Route::group([
                'as' => 'gvg.',
                'prefix' => '/gvg',
            ], function () {
                Route::get('/ranking', [App\Http\Controllers\Web\DB\SOA\GvgController::class, "Ranking"])->name('ranking');
                Route::get('/{eventId}/ranking', [App\Http\Controllers\Web\DB\SOA\GvgController::class, "RankingWithId"])->name('ranking4id')->where('eventId', '[0-9]+');

                route_redirect('/', 'db.sinoalice.region.gvg.ranking');
            });

            Route::group([
                'as' => 'api.',
                'prefix' => '/api2',
                'middleware' => ['api', ThrottleRequests::getApiThrottle(), 'require-scopes', 'ds_enc_v2'],
            ], function () {
                Route::post('/gvg/{eventId}', [App\Http\Controllers\Web\DB\SOA\ApiController::class, "GetGvgRankingsByEventId"])->name('ranking4eid')->where('eventId', '[0-9]+');
                Route::post('/gvg/guild/{guildId}', [App\Http\Controllers\Web\DB\SOA\ApiController::class, "GetGvgRankingsByGuildId"])->name('ranking4gid')->where('guildId', '[0-9]+');
            });
        };
        Route::group(
            [
                'name' => 'region',
                'as' => '.region.',
                'prefix' => '{region?}',
                'where' => ['region' => 'en|jp'],
            ], $optionalLanguageRoutes
        );
        $optionalLanguageRoutes();
    });

    Route::group([
        'as' => '.d4dj',
        'prefix' => 'd4dj',
    ], function () {
        Route::group(
            [
                'as' => '.web.',
                'prefix' => '{region}',
                'where' => ['region' => 'tw|en|jp'],
            ], function () {

                Route::get('/home', [App\Http\Controllers\Web\DB\D4DJController::class, "homeV2"])->name('home');

                Route::group(['prefix' => '/characters', 'as' => 'characters.'], function () {
                    Route::get('/list', [App\Http\Controllers\Web\DB\D4DJ\CharactersController::class, "list"])->name('list');

                    route_redirect('/', 'db.d4dj.web.characters.list');
                });

                Route::group(['prefix' => '/cards', 'as' => 'cards.'], function () {
                    Route::get('/list', [App\Http\Controllers\Web\DB\D4DJ\CardsController::class, "listV2"])->name('list');
                    Route::get('/{cardId}/detail', [App\Http\Controllers\Web\DB\D4DJ\CardsController::class, "detail"])->name('detail')->where('cardId', '[0-9]+');

                    route_redirect('/', 'db.d4dj.web.cards.list');
                });

                Route::group(['prefix' => '/musics', 'as' => 'music.'], function () {
                    Route::get('/list', [App\Http\Controllers\Web\DB\D4DJ\MusicController::class, "listV2"])->name('list');
                    Route::get('/{musicId}/detail', [App\Http\Controllers\Web\DB\D4DJ\MusicController::class, "detail"])->name('detail');
                    Route::get('/clear', [App\Http\Controllers\Web\DB\D4DJ\MusicController::class, "ClearRanking"])->name('clear');

                    route_redirect('/', 'db.d4dj.web.music.list');
                });

                Route::group(['prefix' => '/gachas', 'as' => 'gachas.'], function () {
                    Route::get('/list', [App\Http\Controllers\Web\DB\D4DJ\GachaController::class, "list"])->name('list');
                    Route::get('/{gachaId}', [App\Http\Controllers\Web\DB\D4DJ\GachaController::class, "detail"])->name('detail')->where('gachaId', '[0-9]+');

                    route_redirect('/', 'db.d4dj.web.gachas.list');
                });

                Route::group(['prefix' => '/event', 'as' => 'event.'], function () {
                    Route::get('/list', [App\Http\Controllers\Web\DB\D4DJ\EventController::class, "list"])->name('list');
                    Route::get('/{eventId}/rankings', [App\Http\Controllers\Web\DB\D4DJ\EventController::class, "rankings"])->name('rankings')->where('eventId', '[0-9]+');

                    route_redirect('/', 'db.d4dj.web.event.list');
                });

                Route::group(['prefix' => '/player', 'as' => 'player.'], function () {
                    Route::get('/search', [App\Http\Controllers\Web\DB\D4DJ\PlayerController::class, "search"])->name('search');
                    Route::get('/u/{userId}', [App\Http\Controllers\Web\DB\D4DJ\PlayerController::class, "detail"])->name('detail')->where('userId', '[0-9]+');

                    route_redirect('/', 'db.d4dj.web.player.search');
                });

                Route::group(['prefix' => '/mini-game', 'as' => 'mini-game.'], function () {
                    Route::get('/test', [App\Http\Controllers\Web\DB\D4DJ\MiniGameController::class, "GuessD4"])->name('test');
                });

                Route::group(
                    [
                        'as' => 'api.',
                        'prefix' => 'api/v2',
                        'middleware' => ['api', ThrottleRequests::getApiThrottle()],
                    ], function () {

                        Route::group([
                            'as' => 'gacha.',
                            'prefix' => '/gacha',
                        ], function () {
                            Route::post('/{gachaId}/exec', [App\Http\Controllers\Web\DB\D4DJ\GachaController::class, "execGacha"])->name('exec')->where('gachaId', '[0-9]+');
                        });

                        Route::group([
                            'as' => 'characters.',
                            'prefix' => '/characters'], function () {
                            Route::post('/{character_id}/favourite', [App\Http\Controllers\Web\DB\D4DJ\CharactersController::class, "favourite"])->name('fav')->where('character_id', '[0-9]+');
                        });

                        Route::group([
                            'as' => 'cards.',
                            'prefix' => '/cards',
                        ], function () {
                            Route::post('/{card_id}/favourite', [App\Http\Controllers\Web\DB\D4DJ\CardsController::class, "favourite"])->name('fav')->where('card_id', '[0-9]+');
                        });

                        Route::group([
                            'as' => 'music.',
                            'prefix' => '/music',
                        ], function () {
                            Route::post('/fetch_music_ap_count', [App\Http\Controllers\Web\DB\D4DJ\MusicController::class, "fetch_music_ap_count"])->name('fetch_music_ap_count');
                        });
                    }
                );
                route_redirect('/', 'db.d4dj.web.home');
            }
        );
        Route::redirect('/', '/db/d4dj/jp');
    });

    Route::group([
        'as' => '.pjsk.',
        'prefix' => 'pjsk',
    ], function () {
        Route::middleware('cache.headers:must_revalidate')->group(function () {
            Route::get('/home', [App\Http\Controllers\Web\DB\pjsk\PjskController::class, "index"])->name('home');
            Route::get('/about', [App\Http\Controllers\Web\DB\pjsk\PjskController::class, "about"])->name('about');

            Route::group(['prefix' => '/event', 'as' => 'event.'], function () {
                Route::get('{eventId}/ranking', [App\Http\Controllers\Web\DB\pjsk\EventController::class, "rankingV2"])->name('ranking')->where('eventId', '[0-9]+');
                Route::get('{eventId}/wc/{chapterNo}/ranking', [App\Http\Controllers\Web\DB\pjsk\EventController::class, "rankingV3"])->name('ranking_world_bloom_chapter')->where([
                    'eventId' => '[0-9]+',
                    'chapterNo' => '[0-9]+',
                ]);
                Route::post('/{eventId}/cmt', [App\Http\Controllers\Web\DB\pjsk\EventController::class, "storeCmt"])->name('cmt.create')->where('eventId', '[0-9]+');
                //Route::get('{eventId}', 'EventController@show')->name('show');
                Route::get('/list', [App\Http\Controllers\Web\DB\pjsk\EventController::class, "list"])->name('list');

                Route::get('/border/units', [App\Http\Controllers\Web\DB\pjsk\EventController::class, "unitBorders"])->name('unitBorders');

                Route::get('/border/unit/{unit_type}', [App\Http\Controllers\Web\DB\pjsk\EventController::class, "unitBorders"])->name('unitBorderRankings');

                route_redirect('/', 'db.pjsk.event.list');
            });

            Route::group([
                'as' => '.mvc.',
                'prefix' => '/mvc',
            ], function () {
                Route::get('{hash}/detail', [App\Http\Controllers\Web\DB\pjsk\MstVersionCompareController::class, "detail"])->name('detail');
            });


            Route::group([
                'as' => 'contests.',
                'prefix' => '/contests',
            ], function () {
                Route::get('list', [App\Http\Controllers\Web\DB\pjsk\ContestsController::class, "list"])->name('list');
                Route::get('{ssid}', [App\Http\Controllers\Web\DB\pjsk\ContestsController::class, "show"])->name('show');

                Route::group([
                    'as' => 'sse.',
                    'prefix' => '/sse',
                ], function () {
                    Route::match(['put', 'delete'], '{sseid}/encountered', [App\Http\Controllers\Web\DB\pjsk\ContestsController::class, "encountered_enemy"])->name('encountered_enemy')->where('sseid', '[0-9]+');
                });
                
                route_redirect('/', 'db.pjsk.contests.list');
            });

            Route::group([
                'as' => 'areas.',
                'prefix' => '/areas',
            ], function () {
                Route::get('list', [App\Http\Controllers\Web\DB\pjsk\AreasController::class, "list"])->name('list');
                Route::get('/{areaId}/detail', [App\Http\Controllers\Web\DB\pjsk\AreasController::class, "detail"])->where('areaId', '[0-9]+')->name('detail');
                
                Route::group(['prefix' => '/{areaId}/talks/{character2dId}'], function () {
                    Route::get('', [App\Http\Controllers\Web\DB\pjsk\AreasController::class, "talks"])->name('talks');
                    Route::get('/{json_name}.json', [App\Http\Controllers\Web\DB\pjsk\AreasController::class, "fetchJson"])->where("json_name", "[a-z_]+")->name('json_api');
                })->where('areaId', '[0-9]+')->where('character2dId', '[0-9]+');

                route_redirect('/', 'db.pjsk.areas.list');
            });

            Route::group([
                'as' => 'honor.',
                'prefix' => '/honor',
            ], function () {
                Route::get('list', [App\Http\Controllers\Web\DB\pjsk\HonorController::class, "list"])->name('list');
            });

            Route::group(['prefix' => '/gacha', 'as' => 'gacha.'], function () {
                Route::get('/list', [App\Http\Controllers\Web\DB\pjsk\GachaController::class, "list"])->name('list');
                /*Route::group(['prefix' => '/simulation', 'as' => 'simulation'], function () {
                Route::get('/', [App\Http\Controllers\Web\DB\pjsk\GachaController::class, "simulation"]);
                Route::get('/{sessionId}', [App\Http\Controllers\Web\DB\pjsk\GachaController::class, "simulation"])->name('record')->where('sessionId', '[0-9a-z]{40}');
                });*/
                Route::get('/{gachaId}/info', [App\Http\Controllers\Web\DB\pjsk\GachaController::class, "info"])->name('info')->where('gachaId', '[0-9]+');

                route_redirect('/', 'db.pjsk.gacha.list');
            });

            Route::group(['prefix' => '/card', 'as' => 'card.'], function () {
                Route::get('/list', [App\Http\Controllers\Web\DB\pjsk\CardController::class, "list"])->name('list');
                Route::get('/{cardId}/detail', [App\Http\Controllers\Web\DB\pjsk\CardController::class, "detail"])->name('detail')->where('cardId', '[0-9]+');

                route_redirect('/', 'db.pjsk.card.list');
            });

            Route::group(['prefix' => '/virtuallive', 'as' => 'virtualLive.'], function () {
                Route::get('/list', [App\Http\Controllers\Web\DB\pjsk\VirtualLiveController::class, "list"])->name('list');

                route_redirect('/', 'db.pjsk.virtualLive.list');
            });

            Route::group(['prefix' => '/player', 'as' => 'player.'], function () {
                Route::match(['get', 'post'], '/verify', [App\Http\Controllers\Web\DB\pjsk\PlayerController::class, "verify"])->name('verify');
                Route::get('/{playerId}', [App\Http\Controllers\Web\DB\pjsk\PlayerController::class, "info"])->name('info')->where('playerId', '[0-9]+');

                Route::post('/{playerId}/cmt', [App\Http\Controllers\Web\DB\pjsk\PlayerController::class, "storeCmt"])->name('cmt.create')->where('playerId', '[0-9]+');
            });

            Route::group(['prefix' => '/music', 'as' => 'music.'], function () {
                Route::get('/list', [App\Http\Controllers\Web\DB\pjsk\MusicController::class, "listV2"])->name('list');
                Route::get('/clear', [App\Http\Controllers\Web\DB\pjsk\MusicController::class, "ClearRankingV2"])->name('clear');
                Route::get('/artists', [App\Http\Controllers\Web\DB\pjsk\MusicController::class, "artists"])->name('artists');
                Route::get('/artist/{creatorArtistId}', [App\Http\Controllers\Web\DB\pjsk\MusicController::class, "artist"])->where([
                    'creatorArtistId' => '[0-9]+',
                ])->name('artist');

                route_redirect('/', 'db.pjsk.music.list');
            });

            Route::group(['prefix' => '/rank-match', 'as' => 'rank-match.'], function () {
                Route::get('/ranking', [App\Http\Controllers\Web\DB\pjsk\RankMatchController::class, "ranking"])->name('ranking');

                route_redirect('/', 'db.pjsk.rank-match.ranking');
            });
        });

        route_redirect('/', 'db.pjsk.home');

        Route::group(['as' => 'api.', 'prefix' => 'api', 'middleware' => ['api', ThrottleRequests::getApiThrottle(), 'require-scopes']], function () {
            Route::group(['prefix' => 'v1'], function () {
                Route::group(['prefix' => 'gacha'], function () {
                    Route::post('{gachaId}/exec/{gachaExecType?}', [App\Http\Controllers\Web\DB\pjsk\GachaController::class, "gachaExec"])->where([
                        'gachaId' => '[0-9]+',
                        'gachaExecType' => '[0-9]+',
                    ]);
                });
                Route::group(['prefix' => 'cmt', 'as' => 'cmt.'], function () {
                    Route::post('/{postId}/create.json', [App\Http\Controllers\Web\DB\pjsk\ApiController::class, "storeCmt"])->where([
                        'postId' => '[a-z0-9]+',
                    ])->name('new');
                    Route::delete('/{comment}/delete.json', [App\Http\Controllers\Web\DB\pjsk\ApiController::class, "destroyCmt"])->where([
                        'comment' => '[0-9]+',
                    ])->name('destroy');
                    Route::put('/{comment}/update.json', [App\Http\Controllers\Web\DB\pjsk\ApiController::class, "updateCmt"])->where([
                        'comment' => '[0-9]+',
                    ])->name('update');
                });
            });
            Route::group(['prefix' => 'v2s', "middleware" => ['ds_enc_v2']], function () {
                Route::group(['as' => 'mst.', 'prefix' => 'mst'], function () {
                    Route::post('check_mst_version', [App\Http\Controllers\Web\DB\pjsk\ApiController::class, "check_mst_version"])->name("check_mst_version");
                    Route::post('get_{mst_table}_mst_list', [App\Http\Controllers\Web\DB\pjsk\ApiController::class, "fetch_mst_table"])->where([
                        'mst_table' => '[a-z0-9_]+',
                    ])->name("fetch_mst_table");
                });
            });
        });
    });

    Route::group([
        'as' => '.ensemble',
        'prefix' => 'ensemble',
    ], function () {

        Route::group([
            'as' => '.song.',
            'prefix' => '/song',
        ], function () {
            Route::get('{song_id}/detail/{song_diff?}', [App\Http\Controllers\Web\DB\ensemble\SongController::class, 'detail'])->where('song_id', '[0-9]+')->name('detail');
            Route::get('artists', [App\Http\Controllers\Web\DB\ensemble\SongController::class, 'artist'])->name('artists');
            Route::get('banned_steam', [App\Http\Controllers\Web\DB\ensemble\SongController::class, 'steam_banned_ids'])->name('steam_banned_ids');

            route_redirect('/', 'db.ensemble.song.artists');
        });

        Route::group([
            'as' => '.user.',
            'prefix' => '/user',
        ], function () {
            Route::get('{uid}', [App\Http\Controllers\Web\DB\ensemble\UserController::class, 'detail'])->where('uid', '[0-9]+')->name('detail');
        });

        route_redirect('/', 'db.ensemble.song.artists');
    });

    Route::get('/', function () {
        return view('db/index', []);
    });
};

$GATEWAY_GROUPS = function () use ($DB_GROUP) {
    Route::group(['as' => 'db', 'prefix' => 'db'], $DB_GROUP);

    Route::group([
        'as' => 'sso.',
        'prefix' => 'sso',
    ], function () {
        Route::get('login', [App\Http\Controllers\Web\SessionController::class, 'sso_main'])->name('login');
        Route::delete('login', 'Web\SessionController@destroy')->name('logout');

        Route::group(['prefix' => 'oauth2'], function () {
            Route::get('line', [App\Http\Controllers\Web\SessionController::class, 'sso_oath2_line']);
            Route::get('google', [App\Http\Controllers\Web\SessionController::class, 'sso_oath2_google']);
        });
    });

    Route::group([
        'as' => 'blog.',
        'prefix' => 'blog',
    ], function () {
        Route::get('/home', [App\Http\Controllers\Web\Blog\BlogController::class, "home"])->name('home');
        Route::get('/list', [App\Http\Controllers\Web\Blog\BlogController::class, "list"])->name('list');

        Route::group(['prefix' => '/pid', 'as' => 'post.'], function () {
            Route::get('/{postId}', [App\Http\Controllers\Web\Blog\BlogController::class, "postById"])->where('postId', '[0-9]+')->name('postById');
            Route::middleware(['api', 'auth'])->group(function () {
                Route::post('/{postId}/cmt', [App\Http\Controllers\Web\Blog\BlogCommentController::class, "store"])->where('postId', '[0-9]+')->name('cmt.create');
            });
        });

        Route::group(['prefix' => '/admin', 'as' => 'admin.', 'middleware' => 'auth'], function () {
            Route::resource('posts', App\Http\Controllers\Web\Blog\Admin\PostController::class, ['except' => ['show']]);
        });

        route_redirect('/', 'blog.home');
    });
    Route::group([
        'as' => 'legal.',
        'prefix' => 'legal',
    ], function () {
        Route::get('/terms', function () {
            return view('legal.terms');
        })->name('terms');
        Route::get('/privacy', function () {
            return view('legal.privacy');
        })->name('privacy');
    });
    Route::group([
        'as' => 'webhook.',
        'prefix' => 'webhook',
    ], function () {
        Route::group([
            'as' => 'line.',
            'prefix' => 'line',
        ], function () {
            Route::post('zero', [App\Http\Controllers\WebHook\LINE\ZeroController::class, 'callback']);
        });
    });
    Route::group([
        'as' => 'dearsakura.',
    ], function () {
        Route::post('serverbot/gw/dearsakura/home', [App\Http\Controllers\DearSakuraController::class, 'home']);
        Route::get('serverbot/gw/dearsakura/init', [App\Http\Controllers\DearSakuraController::class, 'init']);
    });

    Route::get('/ads.txt', function () {
        return "google.com, pub-8903262899674676, DIRECT, f08c47fec0942fa0";
    });

    /*Route::get('/', function () {
    return "Nothing here.";
    });*/

    route_redirect('/', 'db');
    Route::any('{catchall}', [App\Http\Controllers\FallbackController::class, 'index'])->where('catchall', '.*')->name('err_catch');
};
$LOCALHOST_GROUPS = function () use ($DB_GROUP) {
    // Route::group(['as' => 'db', 'prefix' => 'db'], $DB_GROUP);

    Route::group(['as' => 'lld'], function () {

        Route::get('/google_version', [App\Http\Controllers\Local\LocalController::class, 'google_version'])->name('google_version');

    });
    
    Route::group([
        'as' => '.gw_dev',
        'prefix' => 'gw_dev',
    ], function () {

        Route::group([
            'as' => '.d4dj',
            'prefix' => 'd4dj',
        ], function () {
            $optionalLanguageRoutes = function () {
                Route::get('/home', 'Web\DB\D4DJController@homeV2')->name('home');
                Route::group([
                    'as' => '.card.',
                    'prefix' => '/card',
                ], function () {
                    Route::get('/list', 'Web\DB\D4DJ\CardsController@listV2')->name('list');
                });
                Route::group([
                    'as' => '.music.',
                    'prefix' => '/music',
                ], function () {
                    Route::get('/list', [App\Http\Controllers\Web\DB\D4DJ\MusicController::class, "listV2"])->name('list');
                });
                Route::group([
                    'as' => '.api.',
                    'prefix' => '/api',
                ], function () {
                    Route::get('query_by_player_id', 'Web\DB\D4DJ\ApiController@QueryByPlayerId');
                    Route::get('set_user_id_for_discord_user_id', 'Web\DB\D4DJ\ApiController@SetUserIdForDiscordUserId');
                    Route::get('query_by_player_for_discord_user_id', 'Web\DB\D4DJ\ApiController@QueryByPlayerIdForDiscordUserId');
                    Route::get('add_track_for_discord_user_id', 'Web\DB\D4DJ\ApiController@AddTrackForDiscordUserId');
                });
            };
            Route::group(
                [
                    'prefix' => '{region?}',
                    'where' => ['region' => 'en|jp|tw'],
                ], $optionalLanguageRoutes
            );
        });
        Route::group([
            'as' => '.pjsr',
            'prefix' => 'pjsr',
        ], function () {

            Route::group([
                'as' => '.api.',
                'prefix' => '/api',
            ], function () {
                //Route::get('get_system_version_mst', 'PjskApiController@GetVersionMst');
                //Route::get('get_data_compare_mst', 'PjskApiController@GetDataCompareMst');
                Route::get('get_user_profile', [App\Http\Controllers\PjskApiController::class, 'GetUserProfile']);
                Route::get('set_user_id_by_discord', [App\Http\Controllers\PjskApiController::class, 'SetUserIdForDiscordUserId']);
                Route::get('add_track_by_discord', [App\Http\Controllers\PjskApiController::class, 'AddTrackForDiscordUserId']);
                Route::get('get_recent_events', [App\Http\Controllers\PjskApiController::class, 'GetRecentEvents']);
            });
        });
        Route::group([
            'as' => '.ensemble',
            'prefix' => 'ensemble',
        ], function () {

            Route::group([
                'as' => '.song.',
                'prefix' => '/song',
            ], function () {
                Route::get('{song_id}/detail/{song_diff?}', [App\Http\Controllers\Web\DB\ensemble\SongController::class, 'detail'])->where('song_id', '[0-9]+');
                //Route::get('get_data_compare_mst', 'PjskApiController@GetDataCompareMst');
            });

            Route::group([
                'as' => '.api.',
                'prefix' => '/api',
            ], function () {
                Route::post('store_song_ranking', [App\Http\Controllers\Web\DB\ensemble\ApiController::class, 'StoreSongRanking']);
            });
        });

        Route::get('remove_sub_by_id', [App\Http\Controllers\ApiController::class, 'RemoveSubById']);
        Route::get('report_sub_failed', [App\Http\Controllers\ApiController::class, 'ReportSubFailed'])->name('report_sub_failed');
        Route::get('request_for_spine_gateway', [App\Http\Controllers\ApiController::class, 'RequestForSpineGateway'])->name('request_for_spine_gateway');
        Route::get('/', function () {
            return view('common.index');
        })->name('index');
    });
};

if (app()->environment('local')) {
    Route::group(['domain' => 'localhost', 'middleware' => ['web']], $GATEWAY_GROUPS);
}else{
    Route::group(['domain' => 'yinmo.deachsword.com', 'middleware' => ['web']], $GATEWAY_GROUPS);
}
Route::group(['domain' => 'php', 'middleware' => ['web'], 'as' => 'internal.'], $LOCALHOST_GROUPS);

Route::group(['domain' => 'dearsakura.deachsword.com', 'middleware' => ['web']], function () {
    Route::group(['middleware' => ['api', ThrottleRequests::getApiThrottle(), 'require-scopes']], function () {
        Route::post('init.php', [App\Http\Controllers\DearSakura\MainController::class, "InitPost"]);
        Route::post('favourites', [App\Http\Controllers\DearSakura\MainController::class, "FavouriteMessage"]);
        Route::delete('favourites', [App\Http\Controllers\DearSakura\MainController::class, "UnFavouriteMessage"]);
        Route::post('rating', [App\Http\Controllers\DearSakura\MainController::class, "RatingMessage"]);
    });

    Route::get('issuetoken', [App\Http\Controllers\DearSakura\MainController::class, "IssueToken"]);
    Route::get('getmessage/{to}', [App\Http\Controllers\DearSakura\MainController::class, "GetMessageByName"]);
    Route::post('get_my_page_info_for_sakura_11', [App\Http\Controllers\DearSakura\MainController::class, "GetPageInfo"]);
    Route::post('session', [App\Http\Controllers\DearSakura\MainController::class, "CheckSession"]);
});
