<div class="">
    <select class="selectpicker my-2 border border-white rounded" data-size="8" data-style="btn-dark"
        data-show-subtext="true" data-width="100%" data-show-content="false" data-live-search="true">
        @foreach ($gachas as $gacha)
            <option data-subtext="招募" value="{{ $gacha['id'] }}"
                data-content='<img class="sk-banner" src="{{ url('db/pjsk/images/ab/gacha/' . $gacha['assetbundleName'] . '/logo/logo.png') }}">'>
                {{ $gacha['name'] }}
            </option>
        @endforeach
    </select>
</div>
<div class="row row-cols-5 my-2 g-0 gy-2" id="gacha-result">
    <div class="col-auto text-center w-100">
        @if ($isViewOnly)
            <span class="border-5 bg-danger">
                你正在查看模擬招募的紀錄, 你無法在此頁面再次進行招募!!
            </span> <br />
            若想進行模擬招募, 請點 <a href="{{ route('db.pjsk.gacha.simulation') }}">這裡</a>
        @else
            <span class="border-5 border-bottom border-info">
                ﾚ(ﾟ∀ﾟ;)ﾍ 請先在上面選擇欲模擬的招募活動 ﾍ( ﾟ∀ﾟ;)ﾉ
            </span>
        @endif
    </div>
</div>
<div class="row row-cols-3 row-cols-lg-5 my-2 g-2 gx-2" id="gacha-rarity-result">
    <div class="col">
        <div class="text-center rounded p-2 h-100" style="background-color: rgba(255, 206, 86, 0.2);">
            4星<br />
            <span id="gacha-rarity4-count">0</span>
            <hr class="mx-2" />
            平均
            <span id="gacha-rarity4-expected-count">0</span>
            次招募
        </div>
    </div>
    <div class="col">
        <div class="text-center rounded p-2 h-100" style="background-color: rgba(54, 162, 235, 0.2);">
            3星<br />
            <span id="gacha-rarity3-count">0</span>
            <hr class="mx-2" />
            平均
            <span id="gacha-rarity3-expected-count">0</span>
            次招募
        </div>
    </div>
    <div class="col">
        <div class="text-center rounded p-2 h-100" style="background-color: rgba(213, 199, 199, 0.2);">
            2星<br />
            <span id="gacha-rarity2-count">0</span>
            <hr class="mx-2" />
            平均
            <span id="gacha-rarity2-expected-count">0</span>
            次招募
        </div>
    </div>
    <div class="col-6 row-cols-lg-auto">
        <div class="text-center rounded bg-secondary p-2 h-100">
            保底<br />
            <span id="gacha-low-to-high-count">0</span>
        </div>
    </div>
    <div class="col-6 row-cols-lg-auto">
        <div class="text-center rounded bg-primary p-2 h-100">
            總數<br />
            <span id="gacha-total-count">0</span>
        </div>
    </div>
</div>

<div class="btn-group-vertical btn-group-sm mb-3 w-100">
    <div class="btn-group btn-group-sm gacha-exec-btn-groups" id="gacha-exec-normal-groups">
        <button type="submit" class="btn btn-outline-success" onclick="execGacha(1)">
            招募一次
            <span
                class="position-absolute top-100 start-50 translate-middle badge rounded-pill bg-danger"
                id="gacha-exec-type1-count">
                0
            </span>
        </button>
        <button type="submit" class="btn btn-outline-success" onclick="execGacha(5)">
            招募十次
            <span class="position-absolute top-100 start-50 translate-middle badge rounded-pill bg-danger"
                id="gacha-exec-type5-count">
                0
            </span>
        </button>
    </div>
    <button class="btn btn-success w-100" disabled>普通招募</button>
</div>

<div class="btn-group-vertical btn-group-sm mb-3 w-100">
    <div class="btn-group btn-group-sm gacha-exec-btn-groups" id="gacha-exec-over1-groups">
        <button type="submit" class="btn btn-outline-primary" onclick="execGacha(6)">
            招募十次<br />
            保證1隻三星
            <span class="position-absolute top-100 start-50 translate-middle badge rounded-pill bg-danger"
                id="gacha-exec-type6-count">
                0
            </span>
        </button>
        <button type="submit" class="btn btn-outline-warning" onclick="execGacha(7)">
            招募十次<br />
            保證1隻四星
            <span class="position-absolute top-100 start-50 translate-middle badge rounded-pill bg-danger"
                id="gacha-exec-type7-count">
                0
            </span>
        </button>
        <button type="submit" class="btn btn-outline-warning" onclick="execGacha(55)">
            招募十次<br />
            保證1隻限定角色
            <span class="position-absolute top-100 start-50 translate-middle badge rounded-pill bg-danger"
                id="gacha-exec-type55-count">
                0
            </span>
        </button>
    </div>
    <button class="btn btn-warning w-100" disabled>保底招募</button>
</div>

<div class="row row-cols-md-2 row-cols-lg-2 my-2">
    <div class="col">
        <canvas id="gacha-rarity-chart"></canvas>
    </div>
    <div class="col">
        <canvas id="gacha-pickup-chart"></canvas>
    </div>
</div>

<div class="alert alert-info" role="alert">
    分享您的結果吧!
    <input class="form-control bg-dark text-white" type="text" value="(進行一次招募後即可分享結果)" id="share-link" readonly>
</div>
