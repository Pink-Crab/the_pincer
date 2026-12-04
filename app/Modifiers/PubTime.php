<?php

namespace App\Modifiers;

use Illuminate\Support\Carbon;
use Statamic\Modifiers\Modifier;

class PubTime extends Modifier
{
    protected static $handle = 'pub_time';

    /** 19:30 becomes "7:30pm", 20:00 becomes "8pm". */
    public function index($value, $params, $context)
    {
        $time = Carbon::parse($value);

        return strtolower($time->minute === 0 ? $time->format('gA') : $time->format('g:iA'));
    }
}
