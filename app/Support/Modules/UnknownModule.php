<?php

namespace App\Support\Modules;

use RuntimeException;

class UnknownModule extends RuntimeException
{
    public static function forKey(string $moduleKey): self
    {
        return new self("Module [{$moduleKey}] was not found.");
    }
}
