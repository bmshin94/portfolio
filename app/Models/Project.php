<?php

namespace App\Models;

use App\Content\MarkdownRenderer;
use App\Content\ProjectType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 프로젝트 글 하나. 본문은 마크다운으로 저장하고 화면에 보여 줄 때 HTML로 바꾼다.
 *
 * @property string $slug
 * @property string $title
 * @property ProjectType $type
 * @property string $summary
 * @property string $period
 * @property string $role
 * @property list<string> $stack
 * @property string $result
 * @property string|null $body
 * @property bool $featured
 * @property bool $published
 * @property int $sort_order
 * @property-read string $bodyHtml
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ProjectImage> $images
 */
class Project extends Model
{
    protected $fillable = [
        'slug', 'title', 'type', 'summary', 'period', 'role', 'stack',
        'result', 'body', 'featured', 'published', 'sort_order',
    ];

    /**
     * DB 기본값과 같게 둔다. 새로 만든 모델을 다시 읽지 않아도 같은 값을 갖게 하기 위해서다.
     */
    protected $attributes = [
        'period' => '',
        'role' => '',
        'result' => '',
        'featured' => false,
        'published' => true,
        'sort_order' => 100,
    ];

    protected function casts(): array
    {
        return [
            'type' => ProjectType::class,
            // stack 은 아래 접근자가 JSON 목록으로 읽고 쓴다(비어 있으면 []).
            'featured' => 'boolean',
            'published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * 첨부한 사진. 순서 칸, 같으면 올린 순서대로.
     *
     * @return HasMany<ProjectImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProjectImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('published', true);
    }

    public function scopeFeatured(Builder $query): void
    {
        $query->where('featured', true);
    }

    /**
     * 순서 오름차순, 같으면 주소 순.
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('slug');
    }

    /**
     * 사용 기술 목록. 비어 있으면 빈 목록.
     */
    protected function stack(): Attribute
    {
        return Attribute::make(
            get: function (?string $value): array {
                $decoded = $value === null ? [] : json_decode($value, true);

                return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
            },
            set: fn (?array $value) => json_encode(array_values($value ?? []), JSON_UNESCAPED_UNICODE),
        );
    }

    protected function bodyHtml(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->body === null || $this->body === ''
                ? ''
                : app(MarkdownRenderer::class)->toHtml($this->body),
        )->shouldCache();
    }
}
