<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class MovieData
{
    /**
     * @param  list<string>|null  $starring
     * @param  list<string>  $genres
     */
    public function __construct(
        public ?string $name,
        public ?string $posterImage,
        public ?string $description,
        public ?string $director,
        public ?array $starring,
        public ?int $runTime,
        public ?int $released,
        public array $genres,
    ) {
    }

    /**
     * @return array{
     *     name: string|null,
     *     poster_image: string|null,
     *     description: string|null,
     *     director: string|null,
     *     starring: list<string>|null,
     *     run_time: int|null,
     *     released: int|null
     * }
     */
    public function toFilmAttributes(): array
    {
        return [
            'name' => $this->name,
            'poster_image' => $this->posterImage,
            'description' => $this->description,
            'director' => $this->director,
            'starring' => $this->starring,
            'run_time' => $this->runTime,
            'released' => $this->released,
        ];
    }
}
