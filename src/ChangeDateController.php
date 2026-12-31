<?php

namespace MohamedLamineTbal\FastForward;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ChangeDateController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->validate(['date' => 'required|date_format:Y-m-d']);

        // time() and date() always use the real clock, so choosing the real today gives exactly 0 seconds.
        $realNow = time();
        $chosen = Carbon::parse($request->input('date').' '.date('H:i:s', $realNow));

        return back()->withCookie(cookie(UseChosenDate::COOKIE, (string) ($chosen->getTimestamp() - $realNow)));
    }
}
