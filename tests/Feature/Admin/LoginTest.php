<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::create(['email' => 'me@example.com', 'password' => 'correct-pass']);
    }

    public function test_guest_is_sent_to_login_and_back_after_signing_in(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->post('/admin/login', ['email' => 'me@example.com', 'password' => 'correct-pass'])->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_login_page_is_korean_and_not_indexed(): void
    {
        $this->get('/admin/login')->assertOk()
            ->assertSee('로그인')->assertSee('로그인 유지')
            ->assertSee('content="noindex, nofollow"', false);
    }

    public function test_wrong_credentials_show_one_generic_message(): void
    {
        foreach ([['me@example.com', 'wrong'], ['nobody@example.com', 'correct-pass']] as [$email, $password]) {
            $this->from('/admin/login')->followingRedirects()
                ->post('/admin/login', ['email' => $email, 'password' => $password])
                ->assertSee('이메일 또는 비밀번호가 올바르지 않습니다.')
                ->assertSee('value="'.$email.'"', false);
            $this->assertGuest();
        }
    }

    public function test_sixth_wrong_attempt_is_locked_out_even_with_the_right_password(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post('/admin/login', ['email' => 'me@example.com', 'password' => 'wrong']);
        }
        $this->from('/admin/login')->followingRedirects()
            ->post('/admin/login', ['email' => 'me@example.com', 'password' => 'correct-pass'])
            ->assertSee('로그인 시도가 너무 많습니다');
        $this->assertGuest();
    }

    public function test_email_case_is_ignored_when_signing_in(): void
    {
        $this->post('/admin/login', ['email' => 'Me@Example.com', 'password' => 'correct-pass'])->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_array_input_is_rejected_not_crashed(): void
    {
        $this->from('/admin/login')->followingRedirects()
            ->post('/admin/login', ['email' => ['x'], 'password' => ['y']])
            ->assertOk();
        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::first())->post('/admin/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_guest_cannot_post_logout(): void
    {
        $this->post('/admin/logout')->assertRedirect('/admin/login');
    }

    public function test_signed_in_user_skips_the_login_page(): void
    {
        $this->actingAs(User::first())->get('/admin/login')->assertRedirect('/admin');
    }

    public function test_public_menu_has_no_admin_link(): void
    {
        $this->get('/')->assertDontSee('/admin', false);
    }
}
