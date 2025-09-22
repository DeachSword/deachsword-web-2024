@extends('blog.app')

@section('title', $title ?? '成員列表')
@section('BLOG_APP', 'Post List')

@section('CSS_SCDN')
    @parent
@endsection


@section('content')
    <div id="app" class="DSBlog">
        <div class="DSBlogFlow">
            <section class="DSBlogIdx">
                <h2>Posts</h2>
                @if (isset($posts))
                    @include('objects._pagination', [
                        'object' => $posts,
                    ])
                    @foreach ($posts as $post)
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
                    @include('objects._pagination', [
                        'object' => $posts,
                    ])
                @else
                    沒有資料
                @endif
            </section>
        </div>
    </div>
@endsection
