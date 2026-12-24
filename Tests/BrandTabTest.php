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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Thelia\Core\Event\Hook\HookRenderBlockEvent;
use TopProducts\Hook\TopProductsHook;

/**
 * The tab writes the id of the edited element in a script: without it, the script is broken and the tab stays empty.
 */
final class BrandTabTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function tabs(): iterable
    {
        yield 'brand' => ['brand', 'addBrandTopProductsTab'];
        yield 'category' => ['category', 'addCategoryTopProductsTab'];
    }

    #[DataProvider('tabs')]
    public function testTheTabCarriesTheIdOfTheEditedElement(string $elementKey, string $method): void
    {
        $hook = new class extends TopProductsHook {
            /** @var array<string, mixed> */
            public array $parameters = [];

            public function __construct()
            {
            }

            public function render(string $templateName, array $parameters = []): string
            {
                $this->parameters = $parameters;

                return $templateName;
            }

            protected function trans(string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
            {
                return $id;
            }
        };

        // The arguments default-twig gives to the "brand.tab" and "category.tab" hooks.
        $event = new HookRenderBlockEvent($elementKey.'.tab', [$elementKey => 59, 'id' => 59]);
        $hook->{$method}($event);

        self::assertCount(1, iterator_to_array($event->get(), false));
        self::assertSame(['elementKey' => $elementKey, 'elementId' => 59], $hook->parameters);
    }
}
