<?php

namespace App\Http\Requests\Admin;

use App\Content\ProjectImages;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * 이미지 올리기 검증. 올리기 폼, 본문 칸 끌어다 놓기(저장된 프로젝트·새 프로젝트) 모두 같은 규칙을 쓴다.
 */
class ImageUploadRequest extends FormRequest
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
        $rules = [
            'image' => [
                'bail', 'required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,gif',
                // 이름만 이미지인 파일을 막기 위해 내용을 직접 읽어 확인한다.
                function (string $attribute, mixed $value, Closure $fail) {
                    if (! $value instanceof UploadedFile || ProjectImages::detectExtension($value) === null) {
                        $fail('jpg, png, webp, gif 이미지만 올릴 수 있습니다.');
                    }
                },
            ],
        ];

        // 아직 저장하지 않은 새 프로젝트는 폼마다 정해진 임시 폴더 이름(upload_key)으로 올린다.
        if ($this->routeIs('admin.uploads.store')) {
            $rules['upload_key'] = ['required', 'string', 'regex:'.ProjectImages::KEY_PATTERN];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => '이미지 파일을 골라 주세요.',
            'image.file' => '이미지 파일을 골라 주세요.',
            'image.uploaded' => '이미지를 올리지 못했습니다. 서버의 업로드 한도(php.ini의 upload_max_filesize)를 넘었을 수 있습니다. README를 참고해 주세요.',
            'image.mimes' => 'jpg, png, webp, gif 이미지만 올릴 수 있습니다.',
            'image.max' => '이미지는 5MB까지 올릴 수 있습니다.',
            'upload_key.*' => '화면을 새로 고친 뒤 다시 시도해 주세요.',
        ];
    }
}
