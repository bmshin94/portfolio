<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    private array $valid = [
        'name' => '김의뢰',
        'email' => 'client@example.com',
        'kind' => 'project',
        'message' => '쇼핑몰 개편을 문의드립니다.',
    ];

    public function test_form_page_shows_fields_and_privacy_notice(): void
    {
        $this->get('/contact?kind=project')->assertOk()
            ->assertSee('프로젝트 의뢰')->assertSee('채용 제안')
            ->assertSee('픽스처 개인정보 안내')
            ->assertSee('value="project" selected', false);
    }

    public function test_valid_submission_sends_mail_and_confirms(): void
    {
        Mail::fake();

        $this->post('/contact', $this->valid)->assertRedirect('/contact')->assertSessionHas('status');

        Mail::assertSent(ContactMessage::class, fn (ContactMessage $m) => $m->hasTo(config('portfolio.contact_to'))
            && $m->hasReplyTo('client@example.com')
            && $m->hasSubject('[포트폴리오 문의] 프로젝트 의뢰 - 김의뢰'));

        $this->get('/contact')->assertSee('문의가 접수되었습니다');
    }

    public function test_mail_body_contains_the_message(): void
    {
        $mail = new ContactMessage('김의뢰', 'client@example.com', 'project', '쇼핑몰 개편을 문의드립니다.');

        $mail->assertSeeInText('쇼핑몰 개편을 문의드립니다.');
        $mail->assertSeeInText('client@example.com');
    }

    public function test_invalid_input_is_rejected_and_sends_nothing(): void
    {
        Mail::fake();

        $this->from('/contact')->post('/contact', ['name' => '', 'email' => 'nope', 'kind' => 'x', 'message' => '짧음'])
            ->assertRedirect('/contact')
            ->assertSessionHasErrors(['name', 'email', 'kind', 'message']);

        Mail::assertNothingSent();
    }

    public function test_invalid_input_shows_korean_errors_and_keeps_what_was_typed(): void
    {
        $this->from('/contact')->followingRedirects()
            ->post('/contact', ['name' => '', 'email' => 'nope', 'kind' => 'x', 'message' => '짧음'])
            ->assertOk()
            ->assertSee('이름을 입력해 주세요.')
            ->assertSee('이메일 형식이 올바르지 않습니다.')
            ->assertSee('문의 종류를 골라 주세요.')
            ->assertSee('내용은 10자 이상 적어 주세요.')
            ->assertSee('value="nope"', false);
    }

    public function test_newline_in_name_and_oversized_message_are_rejected(): void
    {
        Mail::fake();

        $this->post('/contact', [...$this->valid, 'name' => "a\r\nBcc: x@example.com"])->assertSessionHasErrors('name');
        $this->post('/contact', [...$this->valid, 'message' => str_repeat('가', 5001)])->assertSessionHasErrors('message');

        Mail::assertNothingSent();
    }

    public function test_honeypot_submission_looks_successful_but_sends_nothing(): void
    {
        Mail::fake();

        $this->post('/contact', [...$this->valid, 'website' => 'http://spam.example'])
            ->assertRedirect('/contact')->assertSessionHas('status');

        Mail::assertNothingSent();
    }

    public function test_sixth_submission_within_a_minute_is_throttled(): void
    {
        Mail::fake();

        foreach (range(1, 5) as $i) {
            $this->post('/contact', $this->valid)->assertRedirect();
        }

        $this->post('/contact', $this->valid)->assertStatus(429);
    }
}
