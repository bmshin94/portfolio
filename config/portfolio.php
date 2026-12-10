<?php

return [

    /*
    | 프로젝트 마크다운 파일이 들어 있는 폴더.
    */
    'projects_path' => base_path('content'.DIRECTORY_SEPARATOR.'projects'),

    /*
    | 이름, 소개, 기술, 경력을 적는 파일.
    */
    'site_path' => base_path('content'.DIRECTORY_SEPARATOR.'site.yaml'),

    /*
    | 관리 화면에서 올린 이미지를 두는 폴더. 웹에서 바로 보이도록 public 아래에 둔다.
    | (php artisan storage:link 가 필요 없다.)
    */
    'uploads_path' => public_path('uploads'),

    /*
    | 문의 폼 메일을 받을 주소.
    */
    'contact_to' => env('CONTACT_TO_ADDRESS', 'owner@example.com'),

];
