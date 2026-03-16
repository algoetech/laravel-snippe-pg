<?php

namespace Snippe\LaravelSnippePg\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array createPayment(array $data)
 * @method static bool verifyWebhook(string $signature, string $payload)
 * 
 * @see \Snippe\LaravelSnippePg\Snippe
 */
class Snippe extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'snippe';
    }
}
