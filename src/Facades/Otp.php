<?php

namespace Ichtrojan\Otp\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Ichtrojan\Otp\Dto\OtpResponse generate(string $identifier, string $type, int $length = 4, int $validity = 10)
 * @method static bool isValid(string $identifier, string $token)
 * @method static \Ichtrojan\Otp\Dto\OtpResponse validate(string $identifier, string $token)
 *
 * @see \Ichtrojan\Otp\Otp
 */
class Otp extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'otp';
    }
}
