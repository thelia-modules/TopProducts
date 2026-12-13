<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace TopProducts\Tests;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Thelia\Api\Service\API\ResourceCache;
use Thelia\Api\Service\API\ResourceCacheInvalidationListener;
use Thelia\Core\SharedCache\SharedCacheContributorInterface;
use Thelia\Core\SharedCache\SharedCacheInvalidator;
use Thelia\Core\SharedCache\SharedCacheKeyCollector;
use Thelia\Core\SharedCache\SharedCachePurgeQueue;
use Thelia\Core\SharedCache\SharedCachePurgerInterface;
use Thelia\Test\IntegrationTestCase;
use TopProducts\Model\TopProduct;
use TopProducts\SharedCache\TopProductsSharedCacheInvalidation;

/**
 * Runs on a disposable database (`php bin/test-prepare` with DATABASE_NAME ending in `_test`), never on the shop's.
 */
final class SharedCacheTest extends IntegrationTestCase
{
    protected function setUp(): void
    {
        if (!interface_exists(SharedCacheContributorInterface::class)) {
            self::markTestSkipped('The core has no shared cache (Thelia 3.3 and later).');
        }

        $databaseName = $_SERVER['DATABASE_NAME'] ?? getenv('DATABASE_NAME');
        if (!\is_string($databaseName) || !str_ends_with($databaseName, '_test')) {
            self::fail(\sprintf('Refusing to run on the database "%s": use a *_test database.', (string) $databaseName));
        }

        parent::setUp();
    }

    public function testAPageThatReadsTheTopProductsMayBeSharedAndCarriesTheirKeys(): void
    {
        /** @var SharedCacheKeyCollector $collector */
        $collector = $this->getService(SharedCacheKeyCollector::class);
        $collector->reset();

        $collector->record('/api/front/top_products?elementKey=category&elementId=12');

        self::assertTrue($collector->isComplete());
        self::assertContains('top_products', $collector->keys());
        self::assertContains('products', $collector->keys());

        $collector->reset();
    }

    public function testWritingATopProductPurgesThePagesThatReadThem(): void
    {
        $purger = new class implements SharedCachePurgerInterface {
            /** @var list<list<string>> */
            public array $calls = [];

            public function purge(array $keys): void
            {
                $this->calls[] = $keys;
            }
        };
        $queue = new SharedCachePurgeQueue($purger);
        $invalidation = new TopProductsSharedCacheInvalidation(new SharedCacheInvalidator($queue, new ResourceCacheInvalidationListener($this->createStub(ResourceCache::class))));

        /** @var EventDispatcherInterface $dispatcher */
        $dispatcher = $this->getService('event_dispatcher');
        $dispatcher->addSubscriber($invalidation);

        try {
            $fixtures = $this->createFixtureFactory();
            $category = $fixtures->category();
            $product = $fixtures->product($category, $fixtures->taxRule(), $fixtures->currency());
            $topProduct = (new TopProduct())
                ->setElementKey('category')
                ->setElementId((int) $category->getId())
                ->setSelectionCode('shared-cache-test')
                ->setProductId($product->getId())
                ->setPosition(1);
            $topProduct->save();
            $queue->flush();

            self::assertSame([['top_products']], $purger->calls);

            $topProduct->delete();
            $queue->flush();

            self::assertSame([['top_products'], ['top_products']], $purger->calls);
        } finally {
            $dispatcher->removeSubscriber($invalidation);
        }
    }
}
