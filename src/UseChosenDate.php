<?php

namespace MohamedLamineTbal\Handy;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\IpUtils;

class UseChosenDate
{
    public const COOKIE = 'fast_forward_seconds';

    public function handle(Request $request, Closure $next)
    {
        // Second lock, in case a live site is left with APP_ENV=local.
        if (! IpUtils::isPrivateIp($request->ip())) {
            return $next($request);
        }

        $seconds = (int) $request->cookie(self::COOKIE);

        if ($seconds !== 0) {
            // A closure keeps the clock ticking. A fixed date would hang code that waits, like Cache::lock()->block().
            Carbon::setTestNow(fn (CarbonInterface $realNow) => $realNow->addSeconds($seconds));

            // Livewire deletes uploads over a day old, and on a future date a new upload already looks that old.
            config(['livewire.temporary_file_upload.cleanup' => false]);
        }

        try {
            $response = $next($request);

            $this->addBar($response, $seconds !== 0);

            return $response;
        } finally {
            Carbon::setTestNow();
        }
    }

    private function addBar($response, bool $dateIsChanged): void
    {
        if (! $response instanceof Response) {
            return;
        }

        $html = $response->getContent();
        $bodyEnd = strripos($html, '</body>');

        if ($bodyEnd === false) {
            return;
        }

        $bar = view('handy::fast-forward', ['dateIsChanged' => $dateIsChanged])->render();

        $response->setContent(substr_replace($html, $bar, $bodyEnd, 0));
    }
}
