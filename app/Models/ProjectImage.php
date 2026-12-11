<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 프로젝트에 첨부한 사진 한 장. 파일은 public/uploads/projects/{project_id}/{filename} 에 있다.
 *
 * @property int $project_id
 * @property string $filename
 * @property string $alt
 * @property int $sort_order
 */
class ProjectImage extends Model
{
    protected $fillable = ['filename', 'alt', 'sort_order'];

    protected $attributes = [
        'alt' => '',
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function url(): string
    {
        return '/uploads/projects/'.$this->project_id.'/'.$this->filename;
    }
}
