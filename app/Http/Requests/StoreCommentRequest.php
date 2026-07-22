<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'post_id' => 'required|exists:posts,id',
            'parent_id' => 'nullable|exists:comments,id',
            'comment' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'post_id.required' => 'Post ID is required',
            'post_id.exists' => 'Post ID does not exist',
            'parent_id.required' => 'Parent ID is required',
            'parent_id.exists' => 'Parent ID does not exist',
            'comment.required' => 'Comment is required',
        ];
    }
}
