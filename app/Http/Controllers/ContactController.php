<?php

namespace App\Http\Controllers;

use App\Content\Site;
use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController extends Controller
{
    public function show(Request $request): View
    {
        $kind = $request->query('kind');

        return view('contact', [
            'kinds' => ContactRequest::KINDS,
            'selectedKind' => is_string($kind) && array_key_exists($kind, ContactRequest::KINDS) ? $kind : null,
        ]);
    }

    public function send(ContactRequest $request, Site $site): RedirectResponse
    {
        // 자동 프로그램에는 성공한 것처럼 답하고 메일은 보내지 않는다.
        if (! $request->isSpam()) {
            $data = $request->validated();

            try {
                Mail::to(config('portfolio.contact_to'))->send(
                    new ContactMessage($data['name'], $data['email'], $data['kind'], $data['message'])
                );
            } catch (Throwable $e) {
                // 메일 서버 문제로 방문자가 쓴 글이 사라지지 않게 한다.
                report($e);

                $direct = $site->text('email') !== '' ? ' 또는 '.$site->text('email').' 로 직접 보내 주세요.' : '';

                return back()->withInput()->withErrors([
                    'send' => '메일을 보내지 못했습니다. 잠시 후 다시 시도해 주세요.'.$direct,
                ]);
            }
        }

        return redirect()->route('contact')->with('status', '문의가 접수되었습니다. 확인 후 답변드리겠습니다.');
    }
}
