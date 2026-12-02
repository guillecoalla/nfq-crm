<?php

if (! function_exists('money')) {
    function money($value, bool $symbol = true): string
    {
        return number_format((float) $value, 2, ',', '.').($symbol ? ' €' : '');
    }
}
