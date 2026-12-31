<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\OrderReviewReminder\Model\Objection;
use Infrangible\OrderReviewReminder\Model\ResourceModel\Reminder;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Model\Order;
use Magento\Store\Model\Store;
use PHPUnit\Framework\TestCase;

/**
 * Tests the link that ends the mails.
 */
class ObjectionTest extends TestCase
{
    /**
     * The signature of the link only fits to its order.
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testSignature(): void
    {
        $encryptor = $this->createStub(EncryptorInterface::class);
        $encryptor->method('hash')->willReturnCallback(static fn (string $data): string => sha1($data));

        $objection = new Objection($encryptor, $this->createStub(Reminder::class), new Variables());

        $store = $this->createStub(Store::class);
        $store->method('getUrl')->willReturnCallback(
            static fn (string $route, array $parameters): string => (string)$parameters[ 'signature' ]
        );

        $order = $this->createStub(Order::class);
        $order->method('getId')->willReturn('12');
        $order->method('getStore')->willReturn($store);

        $signature = $objection->getUrl($order);

        $this->assertTrue($objection->isValid(12, $signature));
        $this->assertFalse($objection->isValid(13, $signature));
        $this->assertFalse($objection->isValid(12, ''));
    }
}
