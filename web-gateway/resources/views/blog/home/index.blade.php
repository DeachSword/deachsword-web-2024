@extends('blog.app')

@section('title', $title ?? '成員列表')
@section('BLOG_APP', 'Home')

@section('CSS_SCDN')
@parent
@endsection


@section('content')
    <div id="app" class="DSBlog">
        <div class="DSBlogFlow">
            <section class="DSBlogIdx">
                <h2>熱門</h2>
                @if (isset($pop_posts))
                    @foreach ($pop_posts as $post)
                        <a href="{{ $post->url() }}" class="DSBlogPost">
                            <div class="DSPostCover">
                                <img src="{{ $post->cover() }}" alt="{{ $post->title }}">
                            </div>
                            <div class="DSPostContent">
                                <h5 class="DSPostTitlePr">
                                    {{ $post->title }}</h5>
                                <p class="DSPostDescPr">{{ $post->desc }}</p>
                            </div>
                        </a>
                    @endforeach
                @else
                    沒有資料
                @endif
            </section>
            {!! issueAdBlock() !!}
            <section class="DSBlogIdx">
                <h2>最新</h2>
                @if (isset($new_posts))
                    @foreach ($new_posts as $post)
                        <a href="{{ $post->url() }}" class="DSBlogPost">
                            <div class="DSPostCover">
                                <img src="{{ $post->cover() }}" alt="{{ $post->title }}">
                            </div>
                            <div class="DSPostContent">
                                <h5 class="DSPostTitlePr">
                                    {{ $post->title }}</h5>
                                <p class="DSPostDescPr">{{ $post->desc }}</p>
                            </div>
                        </a>
                    @endforeach
                @else
                    沒有資料
                @endif
            </section>
            <section class="DSBlogIdx DSBlogUpdateLogsSc" role="alert">
                <h4>Update Logs</h4>
                @if (isset($uplogs))
                    <p class="DSBlogUpdateLogLs">
                        @foreach ($uplogs as $noti_d => $noti_m)
                            {{ $noti_d }}: {{ $noti_m }}<br />
                        @endforeach
                    </p>
                    <p class="DSBlogUpdateLogLd">{{ $uplogs->keys()->first() }}</p>
                @else
                    沒有資料
                @endif
            </section>
        </div>
    </div>
@endsection
