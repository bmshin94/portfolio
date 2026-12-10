<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function show(Request $request): View
    {
        $kind = (string) $request->query('kind');

        return view('contact', [
            'kinds' => ContactRequest::KINDS,
            'selectedKind' => array_key_exists($kind, ContactRequest::KINDS) ? $kind : null,
        ]);
    }

    public function send(ContactRequest $request): RedirectResponse
    {
        // 자동 프로그램에는 성공한 것처럼 답하고 메일은 보내지 않는다.
        if (! $request->isSpam()) {
            $data = $request->validated();

            Mail::to(config('portfolio.contact_to'))->send(
                new ContactMessage($data['name'], $data['email'], $data['kind'], $data['message'])
            );
        }

        return redirect()->route('contact')->with('status', '문의가 접수되었습니다. 확인 후 답변드리겠습니다.');
    }
}
