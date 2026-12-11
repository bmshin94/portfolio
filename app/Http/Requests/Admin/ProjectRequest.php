<?php

namespace App\Http\Requests\Admin;

use App\Content\ProjectAttachments;
use App\Content\ProjectImages;
use App\Content\ProjectType;
use App\Models\Project;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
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
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => [
                'bail', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,gif',
                // 파일 이름이나 브라우저가 보낸 형식이 아니라, 내용을 읽어 진짜 이미지인지 본다.
                function (string $attribute, mixed $value, Closure $fail) {
                    if (! $value instanceof UploadedFile || ProjectImages::detectExtension($value) === null) {
                        $fail('jpg, png, webp, gif 이미지만 올릴 수 있습니다.');
                    }
                },
            ],
            'image_alt' => ['nullable', 'array'],
            'image_alt.*' => ['nullable', 'string', 'max:150'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
        ];
    }

    /**
     * 프로젝트 하나에 둘 수 있는 사진 수를 센다. 같은 저장에서 지우는 사진은 빼고 센다.
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $project = $this->route('project');
                $current = $project instanceof Project ? $project->images()->count() : 0;
                $removed = $project instanceof Project && $this->removedImageIds() !== []
                    ? $project->images()->whereIn('id', $this->removedImageIds())->count()
                    : 0;

                if ($current - $removed + count($this->newImages()) > ProjectAttachments::MAX_PER_PROJECT) {
                    $validator->errors()->add('images', '사진은 프로젝트 하나에 '.ProjectAttachments::MAX_PER_PROJECT."장까지 둘 수 있습니다. (지금 {$current}장)");
                }
            },
        ];
    }

    /**
     * 사진을 골랐는데 다른 칸 오류로 돌아가면, 고른 파일은 브라우저가 다시 채워 주지 못하므로 다시 고르라고 알린다.
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->newImages() !== []) {
            $this->session()->flash('images_reselect', true);
        }

        parent::failedValidation($validator);
    }

    /**
     * @return list<UploadedFile>
     */
    public function newImages(): array
    {
        $files = $this->file('images');

        return is_array($files) ? array_values(array_filter($files, fn ($f) => $f instanceof UploadedFile)) : [];
    }

    /**
     * @return array<int|string, mixed> 사진 id => 설명
     */
    public function imageAlts(): array
    {
        $alts = $this->input('image_alt');

        return is_array($alts) ? $alts : [];
    }

    /**
     * @return list<int>
     */
    public function removedImageIds(): array
    {
        $ids = $this->input('remove_images');

        return is_array($ids) ? array_values(array_map('intval', array_filter($ids, 'is_numeric'))) : [];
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
            'images.array' => '사진을 다시 골라 주세요.',
            'images.max' => '사진은 한 번에 10장까지 올릴 수 있습니다.',
            'images.*.uploaded' => '사진을 올리지 못했습니다. 서버의 업로드 한도(php.ini)를 넘었을 수 있습니다. README를 참고해 주세요.',
            'images.*.file' => '사진을 올리지 못했습니다. 서버의 업로드 한도(php.ini)를 넘었을 수 있습니다. README를 참고해 주세요.',
            'images.*.max' => '사진은 한 장에 5MB까지 올릴 수 있습니다.',
            'images.*.mimes' => 'jpg, png, webp, gif 이미지만 올릴 수 있습니다.',
            'image_alt.*' => '사진 설명은 150자까지 쓸 수 있습니다.',
            'remove_images.*' => '삭제할 사진을 다시 골라 주세요.',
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
