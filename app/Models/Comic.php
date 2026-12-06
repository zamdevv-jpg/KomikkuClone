<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'id', 'slug', 'title', 'title_key', 'alternative_title', 'description', 'cover_url',
    'cover_portrait_url', 'country_id', 'format', 'status', 'release_year',
    'genres', 'genre_slugs', 'authors', 'artists', 'rating', 'views',
    'bookmark_count', 'likes_count', 'rank', 'latest_chapter_number', 'latest_chapter_at',
    'source', 'source_url', 'synced_at',
])]
class Comic extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'genres' => 'array',
            'genre_slugs' => 'array',
            'authors' => 'array',
            'artists' => 'array',
            'rating' => 'float',
            'views' => 'integer',
            'bookmark_count' => 'integer',
            'likes_count' => 'integer',
            'rank' => 'integer',
            'status' => 'integer',
            'release_year' => 'integer',
            'latest_chapter_number' => 'float',
            'latest_chapter_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class);
    }

    public function latestChapter(): HasOne
    {
        return $this->hasOne(Chapter::class)->ofMany('number', 'max');
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function progresses(): HasMany
    {
        return $this->hasMany(ReadingProgress::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(ComicLike::class);
    }

    protected function cover(): Attribute
    {
        return Attribute::get(
            fn () => $this->cover_portrait_url ?: $this->cover_url,
        );
    }

    protected function backdrop(): Attribute
    {
        return Attribute::get(
            fn () => $this->cover_url ?: $this->cover_portrait_url,
        );
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn () => route('comics.show', $this));
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => config("komik.statuses.{$this->status}", 'Berjalan'));
    }

    protected function formatLabel(): Attribute
    {
        return Attribute::get(fn () => $this->format ? ucfirst($this->format) : 'Komik');
    }

    protected function sourceLabel(): Attribute
    {
        return Attribute::get(fn () => config("komik.sources.{$this->source}.name")
            ?? ucfirst((string) $this->source ?: 'Sumber'));
    }

    protected function sourceHref(): Attribute
    {
        return Attribute::get(fn () => $this->source_url
            ?: config("komik.sources.{$this->source}.site"));
    }

    protected function authorLine(): Attribute
    {
        return Attribute::get(function () {
            $authors = $this->authors ?: [];
            $artists = $this->artists ?: [];

            if ($authors && $artists && $authors !== $artists) {
                return implode(', ', $authors).' · '.implode(', ', $artists);
            }

            return implode(', ', $authors ?: $artists) ?: 'Tanpa penulis';
        });
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->whereLike('title', "%{$term}%", caseSensitive: false)
                ->orWhereLike('alternative_title', "%{$term}%", caseSensitive: false);
        });
    }

    public function scopeFormat(Builder $query, ?string $format): Builder
    {
        return $format ? $query->where('format', $format) : $query;
    }

    public function scopeGenre(Builder $query, ?string $genre): Builder
    {
        return $genre ? $query->whereJsonContains('genre_slugs', $genre) : $query;
    }
}
