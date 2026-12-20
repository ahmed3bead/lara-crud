<?php

namespace Ahmed3bead\LaraCrud\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates name and password; hashes the password in passedValidation(), as the
 * host application's BaseRequest does, so the test can see that the saved input
 * keeps the hashed value.
 */
class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string'],
            'password' => ['sometimes', 'string'],
            'owned' => ['sometimes', 'boolean'],
        ];
    }

    protected function passedValidation(): void
    {
        if ($this->has('password')) {
            $this->merge(['password' => 'hashed:' . $this->input('password')]);
        }

        if ($this->boolean('owned')) {
            // The server sets the owner from the authenticated user, as host applications do.
            $this->merge(['company_id' => 'company-of-the-user']);
        }
    }
}
