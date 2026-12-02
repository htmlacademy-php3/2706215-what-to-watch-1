<?php

namespace App\Models;

use App\Enum\FilmStatus;
use Database\Factories\FilmFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * @property int $id
 * @property string|null $name
 * @property string $imdb_id
 * @property string|null $poster_image
 * @property string|null $preview_image
 * @property string|null $background_image
 * @property string|null $background_color
 * @property string|null $video_link
 * @property string|null $preview_video_link
 * @property string|null $description
 * @property string|null $director
 * @property array|null $starring
 * @property int|null $run_time
 * @property int|null $released
 * @property FilmStatus $status
 * @property bool $is_promo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Genre> $genres
 * @property-read Collection<int, Comment> $comments
 * @property-read float $rating
 * @property-read float|null $average_rating
 * @property-read int $scores_count
 */
#[Fillable([
    'name',
    'imdb_id',
    'poster_image',
    'preview_image',
    'background_image',
    'background_color',
    'video_link',
    'preview_video_link',
    'description',
    'director',
    'starring',
    'run_time',
    'released',
    'status',
    'is_promo',
])]
class Film extends Model
{
    /** @use HasFactory<FilmFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'starring' => 'array',
            'status' => FilmStatus::class,
            'is_promo' => 'boolean',
            'average_rating' => 'float',
            'scores_count' => 'integer',
        ];
    }

    /**
     * Select the film attributes used in lists.
     *
     * @param  Builder<Film>  $query
     */
    #[Scope]
    protected function forList(Builder $query): void
    {
        $query->select([
            'films.id',
            'films.name',
            'films.preview_image',
            'films.preview_video_link',
        ]);
    }

    /**
     * @return BelongsToMany<Genre, $this>
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'film_genre');
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * Get the film's average comment rating.
     *
     * Return 0.0 when no comments have a rating.
     *
     * @return Attribute<float, never>
     * @api
     */
    protected function rating(): Attribute
    {
        return Attribute::make(
            get: fn (): float => $this->comments->avg('rating') ?? 0.0
        );
    }
}
