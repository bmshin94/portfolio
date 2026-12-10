<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * 관리 화면 계정을 만든다. 같은 이메일이 이미 있으면 비밀번호를 바꾼다.
 * (비밀번호를 잊었을 때도 이 명령을 다시 실행하면 된다.)
 */
class CreateAdmin extends Command
{
    protected $signature = 'portfolio:create-admin {--email= : 로그인할 이메일} {--password= : 비밀번호 (8자 이상)}';

    protected $description = '관리 화면 계정을 만들거나 비밀번호를 바꿉니다';

    public function handle(): int
    {
        $email = $this->option('email');
        $email = is_string($email) && $email !== '' ? $email : (string) $this->ask('이메일');

        $password = $this->option('password');
        $password = is_string($password) && $password !== '' ? $password : (string) $this->secret('비밀번호 (8자 이상)');

        // 로그인할 때 대소문자를 가리지 않도록 소문자로 저장한다.
        $email = mb_strtolower(trim($email));

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'min:8']],
            [
                'email.required' => '이메일을 입력해 주세요.',
                'email.email' => '이메일 형식이 올바르지 않습니다.',
                'email.max' => '이메일이 너무 깁니다.',
                'password.required' => '비밀번호를 입력해 주세요.',
                'password.min' => '비밀번호는 8자 이상이어야 합니다.',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->update(['password' => $password]);
            $this->info("비밀번호를 바꿨습니다. ({$email})");
        } else {
            User::create(['email' => $email, 'password' => $password]);
            $this->info("계정을 만들었습니다. ({$email})");
        }

        return self::SUCCESS;
    }
}
