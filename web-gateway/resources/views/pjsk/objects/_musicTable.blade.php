<section class="FillTheWorld">
    <table class="SekaiTable">
        <thead>
            <tr>
                <th></th>
                <th class="SekaiSetting:main SekaiSetting:ts"></th>
                <th>作詞</th>
                <th>作曲</th>
                <th>編曲</th>
                <th></th>
                <th>發布時間</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($musics as $_music)
                <tr>
                    <td>
                        {!! $SekaiHelper::issueMusicCoverByData($_music) !!}
                    </td>
                    <td class="SekaiSetting:ts">
                        {{ $_music['title'] }}
                    </td>
                    <td>
                        {{ $_music['lyricist'] }}
                    </td>
                    <td>
                        {{ $_music['composer'] }}
                    </td>
                    <td>
                        {{ $_music['arranger'] }}
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            {!! $SekaiHelper::issueMusicDiffByData($_music['id']) !!}
                        </div>
                    </td>
                    <td>
                        @php
                            $publishedAt = date('c', $_music['publishedAt'] / 1000);
                        @endphp
                        <time class="js-timeago" datetime="{{ $publishedAt }}"></time>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
