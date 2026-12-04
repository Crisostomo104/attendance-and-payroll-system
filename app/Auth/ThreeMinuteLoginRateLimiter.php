<?php

namespace App\Auth;

use Illuminate\Http\Request;
use Laravel\Fortify\LoginRateLimiter;

class ThreeMinuteLoginRateLimiter extends LoginRateLimiter
{
    private const DECAY_SECONDS = 180;

    public function increment(Request $request)
    {
        $this->limiter->hit($this->throttleKey($request), self::DECAY_SECONDS);
    }
}
