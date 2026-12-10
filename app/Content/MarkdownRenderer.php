<?php

namespace App\Content;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;

/**
 * 프로젝트 본문 마크다운을 HTML로 바꾼다.
 */
final class MarkdownRenderer
{
    private ?MarkdownConverter $converter = null;

    public function toHtml(string $markdown): string
    {
        return $this->converter()->convert($markdown)->getContent();
    }

    private function converter(): MarkdownConverter
    {
        if ($this->converter === null) {
            // 글을 쓰는 사람이 사이트 주인이므로 본문의 HTML은 그대로 둔다.
            $environment = new Environment(['html_input' => 'allow']);
            $environment->addExtension(new CommonMarkCoreExtension);
            $this->converter = new MarkdownConverter($environment);
        }

        return $this->converter;
    }
}
