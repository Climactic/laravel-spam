<?php

namespace Climactic\Spam\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Climactic\Spam\Spam
 */
class Spam extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Climactic\Spam\Spam::class;
    }
}
