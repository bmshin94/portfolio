<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_account_then_changes_its_password(): void
    {
        $this->artisan('portfolio:create-admin', ['--email' => 'me@example.com', '--password' => 'first-pass'])
            ->expectsOutputToContain('계정을 만들었습니다')->assertExitCode(0);
        $this->assertTrue(Hash::check('first-pass', User::first()->password));

        $this->artisan('portfolio:create-admin', ['--email' => 'me@example.com', '--password' => 'second-pass'])
            ->expectsOutputToContain('비밀번호를 바꿨습니다')->assertExitCode(0);
        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('second-pass', User::first()->password));
    }

    public function test_prompts_when_options_are_missing(): void
    {
        $this->artisan('portfolio:create-admin')
            ->expectsQuestion('이메일', 'me@example.com')
            ->expectsQuestion('비밀번호 (8자 이상)', 'prompted-pass')
            ->assertExitCode(0);
        $this->assertTrue(Hash::check('prompted-pass', User::first()->password));
    }

    public function test_rejects_bad_email_and_short_password(): void
    {
        $this->artisan('portfolio:create-admin', ['--email' => 'nope', '--password' => 'long-enough'])
            ->expectsOutputToContain('이메일 형식이 올바르지 않습니다.')->assertExitCode(1);
        $this->artisan('portfolio:create-admin', ['--email' => 'me@example.com', '--password' => 'short'])
            ->expectsOutputToContain('비밀번호는 8자 이상이어야 합니다.')->assertExitCode(1);
        $this->assertSame(0, User::count());
    }

    public function test_email_case_does_not_create_a_second_account(): void
    {
        $this->artisan('portfolio:create-admin', ['--email' => 'Me@Example.com', '--password' => 'first-pass']);
        $this->artisan('portfolio:create-admin', ['--email' => 'me@example.com', '--password' => 'second-pass'])
            ->expectsOutputToContain('비밀번호를 바꿨습니다');

        $this->assertSame(1, User::count());
    }
}
