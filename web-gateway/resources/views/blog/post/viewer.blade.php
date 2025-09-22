@extends('blog.app')

@section('title', $title ?? '成員列表')
@section('subTitle', $subTitle ?? '成員列表')
@section('BLOG_APP', 'Post')

@if(isset($post))
    @section('description', $post->desc)
@endif

@section('CSS_SCDN')
@parent
@endsection

@section('CONTENT_RAW')
    <div id="app" class="DSBlog">
        <div class="DSBlogFlow">
            {!! issueAdBlock('adwith970') !!}
            <section class="DSBlogPostIdx">
                @if (isset($post))
                    <div class="DSBlogContentHeader">
                        <h1 class="DSBlogPostTitle">{{ $post->title }}</h1>
                        <div class="DSBlogPostDetail">
                            @php
                                $cretime = $post->created_at->toISOString();
                                $uptime = $post->updated_at->toISOString();
                            @endphp
                            <div class="DSBlogContentCreatedTime">
                                <time class="js-timeago" datetime="{{ $cretime }}">{{ $cretime }}</time>
                                @if ($cretime != $uptime)
                                    (更新於<time class="js-timeago" datetime="{{ $uptime }}">{{ $uptime }}</time>)
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="DSBlogContent">
                        {!! $post->body !!}
                    </div>
                @else
                    沒有資料
                @endif
            </section>
            {!! issueAdBlock() !!}
            <section class="js-react--post-viewer"></section>
        </div>
    </div>
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-blog-ext" type="application/json">
        {!! $jsonData4Js !!}
    </script>
    @endif
    @if (isset($commentBundle))
        <script id="json-comments" type="application/json">
            {!! json_encode($commentBundle->toArray()) !!}
        </script>
    @endif

    <div class="d-none js-react-turbolinks--script" data-src="{{ unmix4GwAssetsSea('js/blog-ext-viewer.js') }}">
    </div>
    
    
@endsection
