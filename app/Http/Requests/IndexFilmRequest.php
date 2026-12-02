<?php

namespace App\Http\Requests;

use App\Enum\FilmStatus;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexFilmRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (
            !in_array($this->query('status'), [
                FilmStatus::PENDING->value,
                FilmStatus::MODERATE->value,
            ], true)
        ) {
            return true;
        }

        $user = $this->user('sanctum');

        if ($user === null) {
            throw new AuthenticationException();
        }

        return $user->can('moderate');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'genre' => ['integer'],
            'status' => ['sometimes', 'required', Rule::enum(FilmStatus::class)],
            'order_by' => [Rule::in(['released', 'rating'])],
            'order_to' => [Rule::in(['asc', 'desc'])],
        ];
    }
}
