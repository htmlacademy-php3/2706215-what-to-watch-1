<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Override;

class PaginatedResponse extends BaseResponse
{
    /**
     * @param  LengthAwarePaginator<array-key, mixed>  $paginator
     */
    public function __construct(
        protected LengthAwarePaginator $paginator,
        bool $status = true,
        ?string $message = 'Успешная загрузка.',
        int $code = 200,
    ) {
        parent::__construct($status, $message, $code);
    }

    /**
     * Return the page items and pagination fields at the top level.
     *
     * @return array{
     *     data: array<array-key, mixed>,
     *     current_page: int,
     *     first_page_url: string,
     *     last_page_url: string,
     *     next_page_url: string|null,
     *     prev_page_url: string|null,
     *     per_page: int,
     *     total: int
     * }
     */
    #[Override]
    protected function payload(): array
    {
        return [
            'data' => $this->paginator->items(),
            'current_page' => $this->paginator->currentPage(),
            'first_page_url' => $this->paginator->url(1),
            'last_page_url' => $this->paginator->url($this->paginator->lastPage()),
            'next_page_url' => $this->paginator->nextPageUrl(),
            'prev_page_url' => $this->paginator->previousPageUrl(),
            'per_page' => $this->paginator->perPage(),
            'total' => $this->paginator->total(),
        ];
    }
}
