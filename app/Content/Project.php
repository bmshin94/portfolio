<?php

namespace App\Content;

final readonly class Project
{
    /**
     * @param  list<string>  $stack
     */
    public function __construct(
        public string $slug,
        public string $title,
        public ProjectType $type,
        public string $summary,
        public string $period,
        public string $role,
        public array $stack,
        public string $result,
        public bool $featured,
        public int $order,
        public string $bodyHtml,
    ) {}
}
