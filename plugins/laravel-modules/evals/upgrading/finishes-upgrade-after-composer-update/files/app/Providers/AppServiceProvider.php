<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Nwidart\Modules\Facades\Module;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Share the blog's name with every view once the Blog module has booted.
        Event::listen('modules.blog.boot', function () {
            View::share('blogName', config('blog.name'));
        });

        // Boot each enabled module: translations, files and the module boot event.
        foreach (Module::allEnabled() as $module) {
            $module->boot();
        }
    }
}
