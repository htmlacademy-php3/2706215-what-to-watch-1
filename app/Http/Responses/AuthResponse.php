<?php

namespace App\Http\Responses;

use Override;

class AuthResponse extends BaseResponse
{
    /**
     * Initialize an authentication error response.
     */
    public function __construct(
        bool $status = false,
        ?string $message = 'Запрос требует аутентификации.',
        int $code = 401,
    ) {
        parent::__construct($status, $message, $code);
    }

    /**
     * @return array{}
     */
    #[Override]
    protected function payload(): array
    {
        return [];
    }
}
