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
    | 문의 폼 메일을 받을 주소.
    */
    'contact_to' => env('CONTACT_TO_ADDRESS', 'owner@example.com'),

];
