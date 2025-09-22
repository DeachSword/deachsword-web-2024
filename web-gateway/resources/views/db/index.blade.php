@section('title', 'Database')
@section('APP_NAME', 'Database Index')

@section('content')
    <div class="d-flex flex-column gap-4 bg-gradient rounded">
        <h1 class="text-2xl font-bold text-center">Database</h1>
        <section class="p-4 m-2 bg-dark border border-light rounded">
            <h3 class="">世界計畫</h2>
                <p>
                    集中了有關於繁中伺服器的活動排名以及譜面與招募的資訊
                </p>
                <div class="d-flex align-items-center flex-wrap">
                    <div class="flex-fill">
                        <a href="{{ route('db.pjsk.home') }}">
                            <div class="btn btn-primary">
                                繁中服
                            </div>
                        </a>
                    </div>
                    <div class="ms-auto">
                        2023-{{ date('Y') }}
                    </div>
                </div>
        </section>

        <section class="p-4 m-2 bg-dark border border-light rounded">
            <h3 class="">D4DJ Groovy Mix</h2>
                <p>
                    在這裡整理了有關於D4DJ的各種資訊
                </p>
                <div class="d-flex align-items-center flex-wrap">
                    <div class="flex-fill d-inline-flex gap-2">
                        <a href="{{ route('db.d4dj.web.home', ['region' => 'tw']) }}">
                            <div class="btn btn-primary">
                                繁中服
                            </div>
                        </a>
                        <a href="{{ route('db.d4dj.web.home', ['region' => 'jp']) }}">
                            <div class="btn btn-primary">
                                日本サーバー
                            </div>
                        </a>
                        <a href="{{ route('db.d4dj.web.home', ['region' => 'en']) }}">
                            <div class="btn btn-primary">
                                Global ver.
                            </div>
                        </a>
                    </div>
                    <div class="ms-auto">
                        2023-{{ date('Y') }}
                    </div>
                </div>
        </section>

        <section class="p-4 m-2 bg-dark border border-light rounded">
            <h3 class="">神椿市協奏中。</h2>
                <p>
                    來自《KAMITSUBAKI CITY ENSEMBLE》的Steam版本。
                </p>
                <div class="d-flex align-items-center flex-wrap">
                    <div class="flex-fill">
                        <a href="{{ route('db.ensemble.song.artists') }}">
                            <div class="btn btn-primary">
                                Steam
                            </div>
                        </a>
                    </div>
                    <div class="ms-auto">
                        2024-2024
                    </div>
                </div>
        </section>
        
        <section class="p-4 m-2 bg-dark border border-light rounded">
            <h3 class="">SINoALICE</h2>
                <p>
                    死亡愛麗絲已然不在
                </p>
                <div class="d-flex align-items-center flex-wrap">
                    <div class="flex-fill d-inline-flex gap-2">

                    </div>
                    <div class="ms-auto">
                        2023-2024
                    </div>
                </div>
        </section>
    </div>
@endsection

@extends('layouts.app')
