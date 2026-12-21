<?php

namespace App\Service\Ip;

use Symfony\Component\HttpFoundation\Request;

class IpService
{

    public function resolveIp(Request $request): string
    {
        return $request->getClientIp() ?? '';
    }
}
