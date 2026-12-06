<?php

namespace App\Http\Requests;

use App\Models\Exchange;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreExchangeRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('create', Exchange::class);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:120']];
    }
}
