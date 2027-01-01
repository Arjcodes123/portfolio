<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\SitePages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    /** Addresses used to end in .html. A permanent redirect hands their place in search results to the new ones. */
    public function old(Request $request, string $name): RedirectResponse
    {
        abort_unless(in_array($name, SitePages::PAGES, true), 404);

        $query = (string) $request->server('QUERY_STRING');

        return redirect(SitePages::address($name).($query === '' ? '' : '?'.$query), 301);
    }

    public function page(string $name): Response
    {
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
                'loc' => url(SitePages::address($name)),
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
