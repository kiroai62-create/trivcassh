<?php

namespace App\Support;

final class RequestContext
{
    public static function id(): ?string
    {
        return app()->bound('request_id') ? (string) app('request_id') : null;
    }
}
