<?php

namespace App\Http\Responses;

use Override;

class ValidationResponse extends BaseResponse
{
    /**
     * Initialize a validation error response with messages grouped by field.
     *
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(
        protected array $errors,
        bool $status = false,
        ?string $message = 'Переданные данные не корректны.',
        int $code = 422,
    ) {
        parent::__construct($status, $message, $code);
    }

    /**
     * Return the validation messages under the API's errors key.
     *
     * @return array{errors: array<string, list<string>>}
     */
    #[Override]
    protected function payload(): array
    {
        return [
            'errors' => $this->errors,
        ];
    }
}
