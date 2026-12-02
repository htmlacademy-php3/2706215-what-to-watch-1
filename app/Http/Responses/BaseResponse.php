<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Override;
use Symfony\Component\HttpFoundation\Response;

abstract class BaseResponse implements Responsable
{
    /**
     * Initialize common response fields and HTTP status code.
     */
    public function __construct(
        protected bool $status = true,
        protected ?string $message = null,
        protected int $code = 200,
    ) {
    }

    /**
     * Return response-specific fields.
     *
     * @return array<string, mixed>
     */
    abstract protected function payload(): array;

    /**
     * Build the JSON HTTP response.
     *
     * @param  Request  $request
     */
    #[Override]
    public function toResponse(mixed $request): Response
    {
        return new JsonResponse([
            ...$this->payload(),
            'message' => $this->message,
            'status' => $this->status,
        ], $this->code);
    }
}
