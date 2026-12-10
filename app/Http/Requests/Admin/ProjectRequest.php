<?php

namespace App\Http\Requests\Admin;

use App\Content\ProjectType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'slug' => [
                'required', 'string', 'max:100', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::unique('projects', 'slug')->ignore($this->route('project')),
            ],
            'type' => ['required', Rule::enum(ProjectType::class)],
            'summary' => ['required', 'string', 'max:255'],
            'period' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:255'],
            'result' => ['nullable', 'string', 'max:255'],
            'stack' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:100000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'featured' => ['nullable', 'boolean'],
            'published' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => '제목을 입력해 주세요.',
            'title.string' => '제목을 다시 확인해 주세요.',
            'title.max' => '제목은 150자까지 쓸 수 있습니다.',
            'slug.required' => '주소를 입력해 주세요.',
            'slug.string' => '주소를 다시 확인해 주세요.',
            'slug.max' => '주소는 100자까지 쓸 수 있습니다.',
            'slug.regex' => '주소는 영문 소문자, 숫자, 하이픈(-)만 쓸 수 있습니다.',
            'slug.unique' => '이미 쓰고 있는 주소입니다.',
            'type.required' => '종류를 골라 주세요.',
            'type.enum' => '종류를 골라 주세요.',
            'summary.required' => '한 줄 요약을 입력해 주세요.',
            'summary.string' => '한 줄 요약을 다시 확인해 주세요.',
            'summary.max' => '한 줄 요약은 255자까지 쓸 수 있습니다.',
            'period.*' => '기간은 255자까지의 글자로 써 주세요.',
            'role.*' => '역할은 255자까지의 글자로 써 주세요.',
            'result.*' => '성과는 255자까지의 글자로 써 주세요.',
            'stack.*' => '사용 기술은 쉼표로 구분해 500자까지 써 주세요.',
            'body.string' => '본문을 다시 확인해 주세요.',
            'body.max' => '본문이 너무 깁니다. (100,000자까지)',
            'sort_order.*' => '순서는 0부터 9999까지의 숫자로 써 주세요.',
            'featured.*' => '대표 여부를 다시 확인해 주세요.',
            'published.*' => '공개 여부를 다시 확인해 주세요.',
        ];
    }

    /**
     * 검증된 값을 모델에 넣을 형태로 바꾼다.
     *
     * @return array<string, mixed>
     */
    public function projectData(): array
    {
        $v = $this->validated();
        $text = fn (string $key) => trim((string) ($v[$key] ?? ''));

        $stack = array_values(array_filter(
            array_map('trim', explode(',', $text('stack'))),
            fn (string $item) => $item !== '',
        ));

        return [
            'title' => $text('title'),
            'slug' => $text('slug'),
            'type' => $v['type'],
            'summary' => $text('summary'),
            'period' => $text('period'),
            'role' => $text('role'),
            'result' => $text('result'),
            'stack' => $stack,
            'body' => $text('body') === '' ? null : (string) $v['body'],
            'sort_order' => isset($v['sort_order']) ? (int) $v['sort_order'] : 100,
            'featured' => $this->boolean('featured'),
            'published' => $this->boolean('published'),
        ];
    }
}
