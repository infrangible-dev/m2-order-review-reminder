<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Test\Unit\Helper;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Infrangible\OrderReviewReminder\Helper\Data;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests reading the settings.
 */
class DataTest extends TestCase
{
    /**
     * Checks the beginning of the first day in UTC.
     *
     * @param string|null $value
     * @param string|null $expected
     *
     * @dataProvider getDates
     * @return void
     */
    #[DataProvider('getDates')]
    public function testGetOrdersFrom(?string $value, ?string $expected): void
    {
        $helper = $this->createHelper(
            ['general/orders_from' => $value, 'general/locale/timezone' => 'Europe/Berlin']
        );

        $this->assertSame($expected, $helper->getOrdersFrom(1));
    }

    /**
     * Returns the dates.
     *
     * @return array<string, array{string|null, string|null}>
     */
    public static function getDates(): array
    {
        return [
            'winter time' => ['2026-01-31', '2026-01-30 23:00:00'],
            'summer time' => ['2026-07-01', '2026-06-30 22:00:00'],
            'missing'     => [null, null],
            'invalid'     => ['31.01.2026', null]
        ];
    }

    /**
     * Creates the helper with settings.
     *
     * @param array<string, string|null> $values
     *
     * @return Data
     */
    private function createHelper(array $values): Data
    {
        $stores = $this->createStub(Stores::class);

        $stores->method('getStoreConfig')->willReturnCallback(
            static fn (string $path, mixed $default = null): mixed =>
                $values[ str_replace('infrangible_orderreviewreminder/', '', $path) ] ?? $default
        );

        return new Data($stores, new Variables());
    }
}
