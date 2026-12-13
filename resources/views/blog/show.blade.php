@extends('blog.layout', [
    'title' => $post->seoTitle(),
    'ogTitle' => $post->title,
    'description' => $post->seoDescription(),
    'canonical' => $post->url(),
    'ogType' => 'article',
    'image' => $post->coverUrl() ? url($post->coverUrl()) : null,
    'schema' => array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post->title,
        'description' => $post->seoDescription(),
        'url' => $post->url(),
        'mainEntityOfPage' => $post->url(),
        'datePublished' => $post->published_at->toAtomString(),
        'dateModified' => $post->updated_at->toAtomString(),
        'image' => $post->coverUrl() ? url($post->coverUrl()) : null,
        'author' => ['@type' => 'Person', 'name' => 'Abdul Rehman Javaid', 'url' => url('/')],
    ]),
])

@section('content')
  <article class="shell legal prose blog-post">
    <p class="blog-back"><a href="/blog">All posts</a></p>
    <h1 class="display h-md">{{ $post->title }}</h1>
    <p class="blog-date"><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time> · {{ $post->readingMinutes() }} min read</p>

    @if ($post->coverUrl())
      <img class="blog-cover" src="{{ $post->coverUrl() }}" alt="{{ $post->cover_alt }}" loading="eager" decoding="async">
    @endif

    <div class="blog-body">
      {!! $post->html() !!}
    </div>

    @if ($more->isNotEmpty())
      <aside class="blog-more">
        <h2>More posts</h2>
        <ul>
          @foreach ($more as $other)
            <li><a href="{{ $other->url() }}">{{ $other->title }}</a></li>
          @endforeach
        </ul>
      </aside>
    @endif
  </article>
@endsection
