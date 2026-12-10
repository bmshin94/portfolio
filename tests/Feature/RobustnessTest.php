<?php

namespace Tests\Feature;

use App\Content\ProjectRepository;
use App\Content\Site;
use App\Mail\ContactMessage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/**
 * 주인이 콘텐츠 파일에 실수를 하거나, 방문자가 이상한 값을 보내도
 * 사이트가 멈추지 않는지 확인한다.
 */
class RobustnessTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/robust-'.uniqid());
        File::makeDirectory($this->dir, 0755, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    private function useSite(string $yaml): void
    {
        File::put($this->dir.'/site.yaml', $yaml);
        config(['portfolio.site_path' => $this->dir.'/site.yaml']);
    }

    private function project(string $frontMatter): ProjectRepository
    {
        File::put($this->dir.'/one.md', "---\ntitle: 제목\ntype: personal\nsummary: 요약\n{$frontMatter}\n---\n본문");

        return new ProjectRepository($this->dir);
    }

    public function test_array_query_values_do_not_break_pages(): void
    {
        $this->get('/projects?type[]=a')->assertOk()->assertSee('alpha 제목');
        $this->get('/contact?kind[]=x')->assertOk();
    }

    public function test_array_form_values_are_rejected_and_the_form_still_renders(): void
    {
        Mail::fake();

        $this->from('/contact')->followingRedirects()
            ->post('/contact', ['name' => ['x'], 'email' => ['x'], 'kind' => ['x'], 'message' => ['x']])
            ->assertOk()
            ->assertSee('이름을 다시 확인해 주세요.');

        Mail::assertNothingSent();
    }

    public function test_mail_failure_keeps_the_message_and_explains_in_korean(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp down'));

        $this->from('/contact')->followingRedirects()
            ->post('/contact', ['name' => '김의뢰', 'email' => 'client@example.com', 'kind' => 'project', 'message' => '쇼핑몰 개편을 문의드립니다.'])
            ->assertOk()
            ->assertSee('메일을 보내지 못했습니다')
            ->assertSee('test@example.com')
            ->assertSee('쇼핑몰 개편을 문의드립니다.');
    }

    public function test_number_like_and_date_like_values_are_shown_as_typed(): void
    {
        $p = $this->project("period: 2025.10\nresult: 2025-03-01\nrole: 100")->find('one');

        $this->assertSame('2025.10', $p->period);
        $this->assertSame('2025-03-01', $p->result);
        $this->assertSame('100', $p->role);
    }

    public function test_quoted_values_and_trailing_comments_are_read_normally(): void
    {
        $p = $this->project("period: \"2025.10\" # 한 달\nrole: '백엔드: 설계'")->find('one');

        $this->assertSame('2025.10', $p->period);
        $this->assertSame('백엔드: 설계', $p->role);
    }

    public function test_published_no_hides_the_project_and_featured_yes_features_it(): void
    {
        $this->assertNull($this->project('published: no')->find('one'));
        $this->assertNull($this->project('published: "false"')->find('one'));
        $this->assertTrue($this->project('featured: yes')->find('one')->featured);
    }

    public function test_wrongly_typed_site_values_do_not_break_pages(): void
    {
        $this->useSite("name: [a, b]\nheadline: [x]\nintro: {a: 1}\nabout: [y]\nskills: PHP\nemail: [e]\ngithub: [g]\nprivacy_notice: [p]\ncareer:\n  - 글자만 있는 항목\n  - company: [c]\n    period: {a: 1}\n    highlights: 하나뿐\n    stack: [[PHP]]\n");

        foreach (['/', '/projects', '/projects/alpha', '/career', '/contact', '/nope'] as $url) {
            $this->assertNotSame(500, $this->get($url)->getStatusCode(), $url);
        }

        $this->get('/career')->assertSee('PHP')->assertSee('하나뿐');
    }

    public function test_site_accessors_return_safe_types(): void
    {
        $this->useSite("name: 이름\nskills: PHP\ncount: 3\nnested: [[a], b, 2]\n");
        $site = app(Site::class);

        $this->assertSame('이름', $site->text('name'));
        $this->assertSame('3', $site->text('count'));
        $this->assertSame('', $site->text('nested'));
        $this->assertSame('기본', $site->text('nope', '기본'));
        $this->assertSame(['PHP'], $site->list('skills'));
        $this->assertSame(['b', '2'], $site->list('nested'));
        $this->assertSame([], $site->list('nope'));
    }

    public function test_page_title_keeps_korean_names_intact(): void
    {
        $this->useSite("name: 김넷\n");

        $this->get('/')->assertSee('<title>김넷</title>', false);

        $this->useSite("name: 김넷\ntitle: 웹개발자\n");
        $this->app->forgetInstance(Site::class);

        $this->get('/')->assertSee('<title>김넷 · 웹개발자</title>', false);
    }
}
