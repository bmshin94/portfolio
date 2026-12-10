# 포트폴리오

PHP 풀스택 웹개발자의 포트폴리오 사이트입니다. Laravel 13으로 만들었고 데이터베이스 없이 동작합니다.
프로젝트 글은 마크다운 파일로, 소개와 경력은 YAML 파일 하나로 관리합니다.

## 필요한 것

- PHP 8.3 이상 (8.4 이상 권장)
- PHP 확장: `openssl`, `mbstring`, `curl`, `fileinfo`, `zip`
- [Composer](https://getcomposer.org/)

Node.js는 필요 없습니다. CSS는 `public/css/site.css` 한 파일입니다.

## 설치와 실행 (윈도우)

PowerShell에서 프로젝트 폴더로 이동한 뒤 순서대로 실행합니다.

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan serve
```

브라우저에서 <http://127.0.0.1:8000> 을 엽니다. 끌 때는 터미널에서 `Ctrl + C`.

macOS나 리눅스에서는 `copy` 대신 `cp`를 쓰면 됩니다.

## 프로젝트 추가하기

`content/projects/` 폴더에 마크다운 파일을 하나 추가하면 끝입니다.
목록과 상세 페이지가 자동으로 생기고, 코드는 고칠 필요가 없습니다.

**파일명이 주소가 됩니다.** `shop-renewal.md` → `/projects/shop-renewal`
파일명에는 영문 소문자, 숫자, 하이픈(`-`)만 쓸 수 있습니다.

```markdown
---
title: 쇼핑몰 주문 화면 개편
type: freelance
summary: 주문 단계를 5단계에서 2단계로 줄여 구매 완료율을 높였습니다.
period: 2025.03 – 2025.05
role: 기획 정리부터 개발, 배포까지 1인 개발
stack: [PHP, Laravel, MySQL]
result: 구매 완료율 18% 상승
featured: true
order: 1
---

## 문제

어떤 상황이었고 무엇이 문제였는지 적습니다.

## 내가 한 일

- 한 일을 적습니다.

## 결과

- 결과를 숫자와 함께 적습니다.
```

| 항목 | 필수 | 설명 |
|---|---|---|
| `title` | ✅ | 프로젝트 제목 |
| `type` | ✅ | `company`(회사) / `freelance`(외주) / `personal`(개인) 중 하나 |
| `summary` | ✅ | 카드와 상세 페이지 위에 나오는 한 줄 요약 |
| `period` | | 기간 |
| `role` | | 맡은 역할 |
| `stack` | | 사용 기술 목록. `[PHP, MySQL]` 형식 |
| `result` | | 카드 아래와 상세 페이지에 강조되는 성과 한 줄 |
| `featured` | | `true`면 첫 화면의 대표 프로젝트에 나옵니다. 기본값 `false` |
| `order` | | 정렬 순서. 숫자가 작을수록 앞에 나옵니다. 기본값 `100` |
| `published` | | `false`(또는 `no`)면 어디에도 나오지 않습니다(작성 중인 글 보관용). 기본값 `true` |

본문은 일반 마크다운입니다. 이미지는 `public/images/`에 넣고 `![설명](/images/파일명.png)`으로 씁니다.
화면을 공개하기 어려운 프로젝트는 이미지 없이 글만 써도 됩니다.

> 값에 `:` 나 `#` 이 들어가면 따옴표로 감싸 주세요. 예: `role: "백엔드: 설계와 개발"`
>
> 글이 화면에 안 나오면 `storage/logs/laravel.log`를 확인하세요.
> 머리말 형식이 틀린 파일은 건너뛰고 이유를 로그에 남깁니다.

## 소개와 경력 고치기

`content/site.yaml` 파일 하나만 고치면 모든 화면에 반영됩니다.

| 항목 | 쓰이는 곳 |
|---|---|
| `name` | 왼쪽 위 로고, 브라우저 탭 제목, 하단 |
| `title` | 직함. 브라우저 탭 제목 |
| `headline` | 첫 화면의 큰 문장. `*별표*`로 감싼 부분은 초록색으로 강조됩니다 |
| `intro` | 첫 화면 소개 문장, 검색 결과 설명 |
| `about` | 경력 페이지 맨 위의 소개 문단 |
| `skills` | 첫 화면과 경력 페이지의 기술 태그 |
| `email`, `github` | 하단의 연락처 링크 |
| `privacy_notice` | 문의 폼 아래의 개인정보 안내 |
| `career` | 경력 페이지의 연표. 위에 적은 것이 먼저 나옵니다 |

처음 들어 있는 내용은 전부 예시입니다. 자신의 내용으로 바꿔 주세요.

## 문의 메일 받기

처음에는 메일을 실제로 보내지 않고 `storage/logs/laravel.log`에 기록합니다.
메일 서버가 준비되면 `.env`의 아래 값만 바꾸면 됩니다. 코드는 고치지 않습니다.

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=메일 서버 주소
MAIL_PORT=587
MAIL_USERNAME=계정
MAIL_PASSWORD=비밀번호
MAIL_FROM_ADDRESS="보내는 주소"
CONTACT_TO_ADDRESS=문의를 받을 내 메일 주소
```

같은 사람이 1분에 5번 넘게 보내면 잠시 막힙니다.

## 색과 글꼴 바꾸기

`public/css/site.css` 맨 위의 `:root` 안에 색과 글꼴 변수가 모여 있습니다.
포인트 색을 바꾸려면 `--accent` 값만 고치면 됩니다.

## 테스트

```powershell
php artisan test
```

## 폴더 구조

```
content/projects/   프로젝트 글 (마크다운)
content/site.yaml   소개, 기술, 경력
public/css/site.css 스타일
resources/views/    화면 템플릿 (Blade)
app/Content/        콘텐츠 파일을 읽는 코드
app/Http/           컨트롤러와 문의 폼 검증
tests/              자동 테스트
docs/               설계 문서와 디자인 시안
```

## 나중에 할 일

- 이력서 PDF 다운로드 버튼
- 웹서버 배포
