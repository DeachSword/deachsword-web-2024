@extends('pjsk.layouts.app')

@section('title', $title ?? '玩家資料')
@if (isset($APP_NAME))
    @section('PRSKAPP', $APP_NAME)
@endif
@if (isset($subTitle))
    @section('subTitle', $subTitle)
@endif

@section('javascript_headers')
@endsection



@section('CONTENT_RAW')
    @inject('ProjectSekai', 'App\Models\pjsk\ProjectSekai')
    @inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')

    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <div class="text-center">
                <h1>{{ $title }}</h1>
            </div>
        </section>
        @php
            $honors = $ProjectSekai::getMasterData('honors');
            $bondsHonors = $ProjectSekai->getMasterData('bondsHonors');
            $groupByType = $honors
                ->groupBy(function ($item) {
                    return $item['_group_info']['honorType'];
                })
                ->map(function ($item) {
                    return [
                        'c' => $item->count(),
                        'd' => $item,
                    ];
                });
            $groupByType['bonds'] = [
                'c' => $bondsHonors->count(),
                'd' => $bondsHonors,
            ];

            $page = request('pg');
            $honor_type = request('ht');
            $filter_name = request('n');

            $datas = collect();
            if (!empty($honor_type) && isset($groupByType[$honor_type])) {
                $datas = $groupByType[$honor_type]['d']
                    ->filter(function ($item) use ($filter_name) {
                        $name = $item['name'] ?? $item['_group_info']['name'];
                        return empty($filter_name) || str_contains($name, $filter_name);
                    })
                    ->groupBy(function ($item) {
                        return $item['groupId'] ?? $item['bondsGroupId'];
                    })
                    ->map(function ($item) {
                        $_i = $item->first();
                        $name = $_i['name'] ?? $_i['_group_info']['name'];
                        
                        return [
                            'n' => $name,
                            'd' => $item,
                        ];
                    });
            } elseif (!empty($filter_name)) {
                $datas = $honors
                    ->filter(function ($item) use ($filter_name) {
                        return str_contains($item['_group_info']['name'], $filter_name);
                    })
                    ->groupBy(function ($item) {
                        return $item['groupId'];
                    })
                    ->map(function ($item) {
                        return [
                            'n' => $item->first()['_group_info']['name'],
                            'd' => $item,
                        ];
                    });
            }
            $_path = url()->current();
            $_query = request()->query();
            $paginator = null;
            if (!$datas->isEmpty()) {
                $PAGE_SIZE = 50;
                $maxPages = ceil($datas->count() / $PAGE_SIZE);
                $page = clamp(get_int($page), 1, $maxPages);
                $datas = $datas->forPage($page, $PAGE_SIZE);
                $paginator = new Illuminate\Pagination\LengthAwarePaginator($datas, $maxPages * $PAGE_SIZE, $PAGE_SIZE, $page, [
                    'path' => $_path,
                    'query' => $_query,
                ]);
                $paginator->setPageName('pg');
            }
        @endphp
        <section class="SekaiWorld">
            @foreach ($groupByType as $_tt => $_ts)
                @php
                    $qs = $_query;
                    $qs['ht'] = $_tt;
                    unset($qs['pg']);
                    $_q = http_build_query($qs);
                    $_url = $_path . '?' . $_q;
                @endphp
                <div>
                    <a href="{{ $_url }}">
                        {{ $_tt }}({{ $_ts['c'] }})
                    </a>
                </div>
            @endforeach
            <form method="GET">
                <input class="form-control" type="hidden" name="ht" value="{{ $honor_type }}">
                <label class="form-label" for="role">搜尋名稱:</label>
                <div class="input-group">
                    <input class="form-control" type="text" name="n" value="{{ $filter_name }}">

                    <button class="btn btn-primary" type="submit">Filter</button>
                </div>
            </form>

        </section>
        @if (!$datas->isEmpty())
            <section class="SekaiWorld">
                @if (isset($paginator))
                    @include('objects._pagination', [
                        'object' => $paginator,
                    ])
                @endif
                <div class="row g-1">
                    @foreach ($datas as $groupId => $_hds)
                        <div class="col-3 align-content-center">
                            {{ $_hds['n'] }}
                        </div>
                        <div class="col-9">
                            <div class="row row-cols-2 row-cols-lg-3 row-cols-xl-5 g-1">
                                @foreach ($_hds['d'] as $_hd)
                                    @if ($_hd['levels']->isEmpty())
                                        <div class="col">
                                            {!! $SekaiHelper->issueHonorsByData($_hd, $_hd['_group_info']['honorType']) !!}
                                        </div>
                                    @else
                                        @foreach ($_hd['levels'] as $_lv)
                                            @php
                                                $bondsHonorWordId = null;
                                                if(isset($_hd['_bondsHonorWords'])){
                                                    $_bondsHonorWords = $_hd['_bondsHonorWords']->values();
                                                    $bondsHonorWordId = $_bondsHonorWords[$_lv['level']  % $_bondsHonorWords->count()]['id'];
                                                }

                                            @endphp
                                            <div class="col"
                                                title="{{ $_hd['name'] }} Lv.{{ $_lv['level'] }}<br />{{ $_lv['description'] }}<br /><br />加成: {{ $_lv['bonus'] ?? 0 }}">
                                                {!! $SekaiHelper->issueHonorsByData($_hd, $_hd['_group_info']['honorType'] ?? 'bonds', $_lv['level'], [], $bondsHonorWordId) !!}
                                            </div>
                                        @endforeach
                                    @endif
                                @endforeach
                            </div>
                        </div>
                        @if (!$loop->last)
                            <hr />
                        @endif
                    @endforeach
                </div>
                @if (isset($paginator))
                    @include('objects._pagination', [
                        'object' => $paginator,
                    ])
                @endif
            </section>
        @endif
    </section>
    <ins class="adsbygoogle mb-2" style="display:block" data-ad-client="ca-pub-8903262899674676" data-ad-slot="8490823520"
        data-ad-format="auto" data-full-width-responsive="true">
        <script>
            (adsbygoogle = window.adsbygoogle || []).push({});
        </script>
    </ins>
@endsection

@section('javascript_end')
    <script>
        $(function() {
            var lazyLoadInstance = new LazyLoad({
                // Your custom settings go here
            });
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            })
        })
    </script>
@endsection
