<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\SitePages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * The public site: the portfolio pages, the blog and the sitemap. These routes run without sessions or cookies.
 */
class SiteController extends Controller
{
    public function home(): Response
    {
        return $this->html(SitePages::render('index'));
    }

    public function page(string $name): Response|RedirectResponse
    {
        if ($name === 'index') {
            return redirect('/', 301);
        }

        abort_unless(in_array($name, SitePages::PAGES, true), 404);

        return $this->html(SitePages::render($name));
    }

    public function blog(): Response
    {
        $posts = Post::query()->live()->latest('published_at')->get();

        return $this->html(SitePages::decorate(view('blog.index', ['posts' => $posts])->render()));
    }

    public function post(string $slug): Response
    {
        $post = Post::query()->live()->where('slug', $slug)->firstOrFail();

        $more = Post::query()->live()->whereKeyNot($post->getKey())->latest('published_at')->limit(3)->get();

        return $this->html(SitePages::decorate(view('blog.show', ['post' => $post, 'more' => $more])->render()));
    }

    public function sitemap(): Response
    {
        $urls = [];
        foreach (SitePages::PAGES as $name) {
            $urls[] = [
                'loc' => $name === 'index' ? url('/') : url('/'.$name.'.html'),
                'lastmod' => date('Y-m-d', (int) filemtime(SitePages::path($name))),
            ];
        }

        $posts = Post::query()->live()->latest('published_at')->get(['slug', 'updated_at']);
        if ($posts->isNotEmpty()) {
            $urls[] = ['loc' => url('/blog'), 'lastmod' => $posts->max('updated_at')->toDateString()];
        }
        foreach ($posts as $post) {
            $urls[] = ['loc' => $post->url(), 'lastmod' => $post->updated_at->toDateString()];
        }

        return response(view('sitemap', ['urls' => $urls])->render(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function html(string $html): Response
    {
        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
