@extends('blog.layout', [
    'title' => 'Blog, Abdul Rehman Javaid',
    'description' => 'Notes from Abdul Rehman Javaid on building websites, SEO and getting cited by AI assistants.',
    'canonical' => url('/blog'),
])

@section('content')
  <section class="shell legal blog-list">
    <h1 class="display h-md">Blog</h1>
    <p class="lede">Notes on building websites, SEO and getting cited by AI assistants.</p>

    @forelse ($posts as $post)
      <article class="blog-card">
        <p class="blog-date"><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time> · {{ $post->readingMinutes() }} min read</p>
        <h2><a href="{{ $post->url() }}">{{ $post->title }}</a></h2>
        @if ($post->excerpt)
          <p>{{ $post->excerpt }}</p>
        @endif
      </article>
    @empty
      <p>The first post is on its way.</p>
    @endforelse
  </section>
@endsection
