<?php

namespace App\Http\Requests;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'max:5000'],
            'google_book_id' => ['nullable', 'string'],
            'spoiler' => ['nullable', 'boolean'],
            'progress_page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Custom validation rules and consistency checks.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $bookId = $this->input('google_book_id');
            $progressPage = $this->input('progress_page');

            if (empty($bookId) && !is_null($progressPage)) {
                $validator->errors()->add('progress_page', 'A página de progresso só pode ser informada quando um livro for referenciado.');
                return;
            }

            if (!empty($bookId) && !is_null($progressPage)) {
                $book = Book::where('google_book_id', $bookId)->first();
                if ($book && $book->pages && $progressPage > $book->pages) {
                    $validator->errors()->add('progress_page', "A página informada ({$progressPage}) não pode ser maior que o total de páginas do livro ({$book->pages}).");
                }
            }
        });
    }

    /**
     * Custom error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'content.required' => 'O conteúdo do post é obrigatório.',
            'content.max' => 'O conteúdo não pode exceder 5000 caracteres.',
            'spoiler.boolean' => 'O campo spoiler deve ser verdadeiro ou falso.',
            'progress_page.integer' => 'A página de progresso deve ser um número inteiro.',
            'progress_page.min' => 'A página de progresso deve ser no mínimo 1.',
        ];
    }
}
