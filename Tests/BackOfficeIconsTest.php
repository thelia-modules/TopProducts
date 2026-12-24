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

use PHPUnit\Framework\TestCase;

/**
 * The Twig back-office ships Bootstrap Icons, not the Glyphicons of the former one: a button drawn with them is blank.
 */
final class BackOfficeIconsTest extends TestCase
{
    public function testTheTabUsesTheIconsOfTheBackOffice(): void
    {
        $script = file_get_contents(__DIR__.'/../templates/backOffice/default/top_products/assets/dist/js/app.js');

        self::assertIsString($script);
        self::assertStringNotContainsString('glyphicon', $script);
        self::assertStringContainsString('bi bi-check2', $script);
    }
}
