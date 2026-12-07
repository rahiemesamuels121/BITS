<?php

namespace App\Models;

use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'short_description', 'hyperlink', 'published_at', 'image_path', 'image_alt'])]
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    public function imageUrl(): ?string
    {
        if (! $this->image_path || ! str_starts_with($this->image_path, 'articles/') || str_contains($this->image_path, '..') || str_contains($this->image_path, '\\')) {
            return null;
        }

        return Storage::disk('public')->url($this->image_path);
    }

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }
}
