<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    /**
     * 문의 종류. 값 => 화면에 보이는 이름.
     */
    public const KINDS = [
        'hiring' => '채용 제안',
        'project' => '프로젝트 의뢰',
        'other' => '기타',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * 사람에게 보이지 않는 칸이 채워져 있으면 자동 프로그램이 보낸 것으로 본다.
     */
    public function isSpam(): bool
    {
        return $this->filled('website');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if ($this->isSpam()) {
            return [];
        }

        return [
            'name' => ['required', 'string', 'max:50', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'email', 'max:100'],
            'kind' => ['required', Rule::in(array_keys(self::KINDS))],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => '이름을 입력해 주세요.',
            'name.max' => '이름은 50자까지 적을 수 있습니다.',
            'name.not_regex' => '이름에는 줄바꿈을 넣을 수 없습니다.',
            'name.string' => '이름을 다시 확인해 주세요.',
            'email.required' => '이메일을 입력해 주세요.',
            'email.email' => '이메일 형식이 올바르지 않습니다.',
            'email.string' => '이메일 형식이 올바르지 않습니다.',
            'email.max' => '이메일은 100자까지 적을 수 있습니다.',
            'kind.required' => '문의 종류를 골라 주세요.',
            'kind.in' => '문의 종류를 골라 주세요.',
            'message.required' => '내용을 입력해 주세요.',
            'message.string' => '내용을 다시 확인해 주세요.',
            'message.min' => '내용은 10자 이상 적어 주세요.',
            'message.max' => '내용은 5000자까지 적을 수 있습니다.',
        ];
    }
}
