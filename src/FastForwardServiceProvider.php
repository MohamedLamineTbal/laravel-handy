<?php

namespace MohamedLamineTbal\FastForward;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class FastForwardServiceProvider extends ServiceProvider
{
    public function boot(Kernel $kernel): void
    {
        if (! $this->app->isLocal()) {
            return;
        }

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'fast-forward');

        // Runs inside the session and CSRF middleware, so their cookies keep real expiry
        // dates, and before the app's own middleware, so those see the chosen date.
        $kernel->appendMiddlewareToGroup('web', UseChosenDate::class);
        $kernel->addToMiddlewarePriorityBefore(SubstituteBindings::class, UseChosenDate::class);

        Queue::extend('database', fn () => new RealTimeDatabaseConnector($this->app['db']));
    }
}
