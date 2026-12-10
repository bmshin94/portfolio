<?php

namespace App\Providers;

use App\Content\ProjectImages;
use App\Content\Site;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // 테스트에서 업로드 폴더 설정을 바꿀 수 있도록 매번 새로 만든다.
        $this->app->bind(ProjectImages::class, fn () => new ProjectImages(config('portfolio.uploads_path')));

        $this->app->singleton(Site::class, fn () => new Site(config('portfolio.site_path')));
    }

    public function boot(): void
    {
        // 모든 화면에서 $site 로 사이트 정보를 쓸 수 있게 한다.
        View::composer('*', fn ($view) => $view->with('site', $this->app->make(Site::class)));
    }
}
