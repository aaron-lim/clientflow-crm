<?php

namespace App\Support\Modules;

use RuntimeException;

class CannotDisableCoreModule extends RuntimeException
{
    public static function make(): self
    {
        return new self('The core module cannot be disabled.');
    }
}
