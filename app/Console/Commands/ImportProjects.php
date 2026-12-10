<?php

namespace App\Console\Commands;

use App\Content\MarkdownProjectReader;
use App\Models\Project;
use Illuminate\Console\Command;

class ImportProjects extends Command
{
    protected $signature = 'portfolio:import-projects {--path= : 마크다운 파일이 있는 폴더 (기본: content/projects)}';

    protected $description = 'content/projects 의 마크다운 프로젝트 글을 데이터베이스로 가져옵니다';

    public function handle(): int
    {
        $path = $this->option('path');
        $path = is_string($path) && $path !== '' ? $path : (string) config('portfolio.projects_path');

        $result = (new MarkdownProjectReader($path))->read();

        $imported = 0;
        $existing = 0;

        foreach ($result['projects'] as $data) {
            // 이미 있는 주소는 건드리지 않는다. 관리 화면에서 고친 내용을 덮어쓰지 않기 위해서다.
            if (Project::where('slug', $data['slug'])->exists()) {
                $existing++;

                continue;
            }

            Project::create($data);
            $imported++;
        }

        foreach ($result['skipped'] as $skip) {
            $this->warn("형식 오류: {$skip['file']} — {$skip['reason']}");
        }

        $this->info("가져옴 {$imported}개, 이미 있어 건너뜀 {$existing}개, 형식 오류 ".count($result['skipped']).'개');

        return self::SUCCESS;
    }
}
