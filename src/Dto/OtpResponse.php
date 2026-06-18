<?php

namespace Ichtrojan\Otp\Dto;

class OtpResponse
{
    public bool $status;
    public string $message;
    public ?string $token;

    public function __construct(bool $status, string $message, ?string $token = null)
    {
        $this->status = $status;
        $this->message = $message;
        $this->token = $token;
    }
}
