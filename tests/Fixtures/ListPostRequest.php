<?php

namespace Ahmed3bead\LaraCrud\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;

class ListPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }
}
