<?php

namespace App\Support;

use Illuminate\Http\Request;

class SearchHelper
{
    public static function stringParam(Request $request, string $key = 'q'): string
    {
        $value = $request->input($key);

        return is_string($value) ? trim($value) : '';
    }

    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
