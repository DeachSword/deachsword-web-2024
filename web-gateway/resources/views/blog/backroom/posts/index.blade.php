@extends('blog.app')

@section('title', $title ?? '成員列表')
@section('BLOG_APP', 'Home')

@section('CSS_SCDN')
@parent
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/blog-ext.css') }}" data-turbolinks-track="reload">
@endsection


@section('content')
    <div id="app" class="DSBlog">
        <div class="DSBlogFlow">
            <section>
                <h2>文章列表</h2>
                @if (isset($posts))
                    <div class="DSBlogBackRoomPostIdx">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col"">
                                        標題
                                    </th>
                                    <th scope="col">
                                        觀看次數
                                    </th>
                                    <th scope="col">
                                        Action
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($posts as $post)
                                    <tr>
                                        <th scope="row">
                                            <a href="{{ $post->url() }}">
                                                {{ $post->title }}
                                            </a>
                                        </th>
                                        <td>
                                            {{ $post->view_count }}
                                        </td>
                                        <td>
                                            <a href="{{ $post->edit_url() }}">
                                                <div class="btn">Edit</div>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    沒有資料
                @endif
            </section>
        </div>
    </div>
@endsection
