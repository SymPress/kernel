<?php

declare(strict_types=1);

namespace SymPress\Kernel\Tests\Routing;

use SymPress\Kernel\Attribute\Route;

final class HostRestrictedRestController
{
    #[Route(
        '/internal',
        methods: ['GET'],
        host: 'internal.example.test',
        format: 'json',
        options: [
            'rest_namespace' => 'kernel-internal/v1',
            'public'         => true,
        ],
    )]
    public function __invoke(): array
    {
        return [];
    }
}
