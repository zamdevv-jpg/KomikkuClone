<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'id', 'comic_id', 'source', 'source_url', 'number', 'title', 'thumbnail_url', 'view_count',
    'page_count', 'pages', 'pages_fetched_at', 'released_at',
])]
class Chapter extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'number' => 'float',
            'view_count' => 'integer',
            'page_count' => 'integer',
            'pages' => 'array',
            'pages_fetched_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function comic(): BelongsTo
    {
        return $this->belongsTo(Comic::class);
    }

    protected function label(): Attribute
    {
        return Attribute::get(function () {
            $number = rtrim(rtrim(number_format($this->number, 2, '.', ''), '0'), '.');

            return 'Chapter '.$number;
        });
    }

    protected function displayTitle(): Attribute
    {
        return Attribute::get(
            fn () => $this->title ?: $this->label,
        );
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }
}
