<?php

if (! function_exists('vnd')) {
    function vnd(int|float|string|null $amount): string
    {
        return number_format((float) ($amount ?? 0), 0, ',', '.').'₫';
    }
}
