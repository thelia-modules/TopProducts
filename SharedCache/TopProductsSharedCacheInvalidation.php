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

namespace TopProducts\SharedCache;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Thelia\Core\SharedCache\SharedCacheInvalidator;

/**
 * Purges the shared pages that read the top products when one is added, replaced, moved or
 * removed. The back office writes the table directly: the events heard are those of the model.
 */
final readonly class TopProductsSharedCacheInvalidation implements EventSubscriberInterface
{
    /** The events of the generated model `TopProducts\Model\Event\TopProductEvent`. */
    public const WRITES = [
        'propel.post.save.top_product',
        'propel.post.delete.top_product',
    ];

    public function __construct(private SharedCacheInvalidator $invalidator)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return array_fill_keys(self::WRITES, ['onWrite', -255]);
    }

    public function onWrite(): void
    {
        $this->invalidator->purge([TopProductsSharedCacheContributor::KEY]);
    }
}
