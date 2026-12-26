<?php

namespace App\Http\Requests\Ib39;

use App\Models\Ib39FeaProcessing;
use Illuminate\Foundation\Http\FormRequest;

class IndexFeaProcessingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Ib39FeaProcessing::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:1000,9998'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $year = $this->query('year');
        $this->merge([
            'year' => is_string($year) && preg_match('/^[1-9][0-9]{3}$/D', $year) && $year !== '9999' ? (int) $year : null,
        ]);
    }
}
