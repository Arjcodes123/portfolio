<?php

namespace App\Models;

use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A blog post, served at /blog/{slug}. Live when published and its publish date has passed,
 * so a future date schedules it.
 */
#[Fillable(['title', 'slug', 'excerpt', 'body', 'cover_image', 'cover_alt', 'status', 'published_at', 'meta_title', 'meta_description', 'author_id'])]
#[UseFactory(PostFactory::class)]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    public const STATUSES = ['draft' => 'Draft', 'published' => 'Published'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    #[Scope]
    protected function live(Builder $query): Builder
    {
        return $query->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->status === 'published' && $this->published_at !== null && $this->published_at->isPast();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function url(): string
    {
        return url('/blog/'.$this->slug);
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? Storage::disk('uploads')->url($this->cover_image) : null;
    }

    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->title.', Abdul Rehman Javaid';
    }

    public function seoDescription(): string
    {
        return $this->meta_description ?: Str::limit(trim(strip_tags((string) ($this->excerpt ?: $this->body))), 155);
    }

    /**
     * The post body, cleaned of scripts and anything else that should not run on the page.
     */
    public function html(): string
    {
        return Str::sanitizeHtml((string) $this->body);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->body)) / 220));
    }
}
