<?php

namespace Tests\Unit;

use App\Content\Site;
use Tests\TestCase;

class SiteTest extends TestCase
{
    public function test_reads_nested_keys_and_defaults(): void
    {
        $site = new Site(base_path('tests/fixtures/content/site.yaml'));

        $this->assertSame('테스트이름', $site->get('name'));
        $this->assertSame(['PHP', 'Laravel'], $site->get('skills'));
        $this->assertSame('픽스처 회사', $site->get('career.0.company'));
        $this->assertSame('x', $site->get('nope.deep', 'x'));
    }

    public function test_missing_file_returns_defaults(): void
    {
        $this->assertSame('d', (new Site(base_path('nope.yaml')))->get('name', 'd'));
    }
}
