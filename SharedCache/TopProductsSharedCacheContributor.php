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

use Thelia\Core\SharedCache\SharedCacheContributorInterface;

/**
 * The top products are the same for every visitor: a page that reads them may be shared. It is
 * purged when a top product is written, and when one of the products it embeds changes (a change
 * of a product purges the `products` key).
 *
 * Registered only on a core that has the shared cache (Thelia 3.3 and later).
 */
final readonly class TopProductsSharedCacheContributor implements SharedCacheContributorInterface
{
    public const KEY = 'top_products';

    public function readableResources(): array
    {
        return [
            '/api/front/top_products' => [self::KEY, 'products'],
        ];
    }

    public function shareableViews(): array
    {
        return [];
    }
}
