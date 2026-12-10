<?php

namespace App\Console\Commands;

use App\Content\MarkdownProjectReader;
use App\Models\Project;
use Illuminate\Console\Command;
use Throwable;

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
        $failed = [];

        foreach ($result['projects'] as $data) {
            // 이미 있는 주소는 건드리지 않는다. 관리 화면에서 고친 내용을 덮어쓰지 않기 위해서다.
            if (Project::where('slug', $data['slug'])->exists()) {
                $existing++;

                continue;
            }

            try {
                Project::create($data);
                $imported++;
            } catch (Throwable $e) {
                // 파일 하나가 저장되지 않아도 나머지는 계속 가져온다.
                $failed[] = ['file' => $data['slug'].'.md', 'reason' => $e->getMessage()];
            }
        }

        foreach ($result['skipped'] as $skip) {
            $this->warn("형식 오류: {$skip['file']} — {$skip['reason']}");
        }

        foreach ($failed as $fail) {
            $this->error("저장 실패: {$fail['file']} — {$fail['reason']}");
        }

        $summary = "가져옴 {$imported}개, 이미 있어 건너뜀 {$existing}개, 형식 오류 ".count($result['skipped']).'개';
        $this->info($failed === [] ? $summary : $summary.', 저장 실패 '.count($failed).'개');

        return self::SUCCESS;
    }
}
