<?php

declare(strict_types=1);

namespace SymPress\Kernel\Tests\Kernel;

use RuntimeException;
use SymPress\Kernel\Bundle\AbstractBundle;
use SymPress\Kernel\Bundle\BundleMetadata;
use Symfony\Component\DependencyInjection\ServicesResetter;
use Symfony\Contracts\Service\ShutdownInterface;

final class PartialBootShutdownTest extends KernelTestCase
{
    public function testFailedBundleBootReleasesOnlyStartedBundlesAndTheirServices(): void
    {
        $root = $this->tmpPath('partial-boot');
        mkdir($root, 0700, true);
        $kernel = $this->kernel($root);
        $failing = new class extends AbstractBundle {
            public ?ShutdownResource $resource = null;
            public int $shutdowns = 0;

            public function boot(): void
            {
                $this->resource = $this->container->get('resource');
                throw new RuntimeException('boot failed');
            }

            public function shutdown(): void
            {
                ++$this->shutdowns;
                throw new RuntimeException('shutdown failed');
            }
        };
        $waiting = new TrackingKernelBundle($root);
        $registry = $this->registryWithBundle($root, $failing);
        $registry->add(new BundleMetadata('sympress/waiting', 'library', 'waiting', $root, $root . '/composer.json', $waiting));
        $container = $kernel->createContainer();
        $files = $kernel->configureContainer($container->builder(), $container, $registry);
        $container->builder()->register('resource', ShutdownResource::class)->setPublic(true)
            ->addTag('kernel.reset', ['method' => 'close', 'on_shutdown' => 'only']);
        $kernel->createRuntimeContainer($container, $registry, $files);

        try {
            $kernel->boot($container, $registry);
            self::fail('Expected bundle boot to fail.');
        } catch (RuntimeException $error) {
            self::assertSame('boot failed', $error->getMessage());
        }

        $kernel->shutdown();
        self::assertSame(1, $failing->shutdowns);
        self::assertFalse($waiting->booted);
        self::assertFalse($waiting->shutdown);
        self::assertNotNull($failing->resource);
        self::assertSame(is_a(ServicesResetter::class, ShutdownInterface::class, true) ? 1 : 0, $failing->resource->closed);
    }
}
