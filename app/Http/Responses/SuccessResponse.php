<?php

namespace App\Http\Responses;

class SuccessResponse extends BaseResponse
{
    /**
     * Initialize a successful response with the requested data.
     *
     * @param  array<array-key, mixed>  $data
     */
    public function __construct(
        protected array $data,
        bool $status = true,
        ?string $message = 'Успешная загрузка',
        int $code = 200,
    ) {
        parent::__construct($status, $message, $code);
    }

    /**
     * Return the requested data under the API's data key.
     *
     * @return array{data: array<array-key, mixed>}
     */
    protected function payload(): array
    {
        return $this->compact([
            'data' => $this->data,
        ]);
    }
}
