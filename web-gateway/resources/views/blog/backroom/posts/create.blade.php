@extends('blog.app')

@section('title', $title ?? '成員列表')
@section('BLOG_APP', 'Create Post')

@section('CSS_SCDN')
    @parent
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/blog-ext.css') }}" data-turbolinks-track="reload">
    
@endsection


@section('content')
    <div id="app" class="DSBlog">
        <div class="DSBlogFlow">
            <section>
                <h2>創建文章</h2>

            </section>
            <section class="js-react--blog-adm-post-create DSBlogPostIdx"></section>
        </div>
    </div>
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-blog-ext" type="application/json">
        {!! $jsonData4Js !!}
    </script>
    @endif

    <div class="d-none js-react-turbolinks--script" data-src="{{ unmix4GwAssetsSea('js/blog-adm-post-create.js') }}">
    </div>
@endsection
