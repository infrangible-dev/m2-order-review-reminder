<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Product as ProductHelper;
use Infrangible\OrderReviewReminder\Model\Products;
use Magento\Catalog\Model\Product;
use Magento\Framework\Escaper;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item;
use PHPUnit\Framework\TestCase;

/**
 * Tests selecting the products that can be reviewed.
 */
class ProductsTest extends TestCase
{
    /**
     * Refunded, repeated and hidden products are left out.
     *
     * @return void
     */
    public function testProducts(): void
    {
        $products = [
            1 => $this->createProduct(1, true),
            2 => $this->createProduct(2, true),
            3 => $this->createProduct(3, false)
        ];

        $productHelper = $this->createStub(ProductHelper::class);
        $productHelper->method('loadProduct')->willReturnCallback(
            static fn (int $productId): Product => $products[ $productId ]
        );

        $order = $this->createStub(Order::class);
        $order->method('getStoreId')->willReturn('1');
        $order->method('getAllVisibleItems')->willReturn(
            [$this->createItem(1, 0), $this->createItem(1, 0), $this->createItem(2, 2), $this->createItem(3, 0)]
        );

        $result = (new Products($productHelper, $this->createStub(Escaper::class), new Variables()))
            ->getProducts($order);

        $this->assertSame([$products[ 1 ]], $result);
    }

    /**
     * Creates an item with two pieces.
     *
     * @param int $productId
     * @param int $refunded
     *
     * @return Item
     */
    private function createItem(int $productId, int $refunded): Item
    {
        $item = $this->createStub(Item::class);
        $item->method('getProductId')->willReturn($productId);
        $item->method('getQtyOrdered')->willReturn(2.0);
        $item->method('getQtyRefunded')->willReturn((float)$refunded);

        return $item;
    }

    /**
     * Creates a product.
     *
     * @param int $productId
     * @param bool $isVisible
     *
     * @return Product
     */
    private function createProduct(int $productId, bool $isVisible): Product
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn((string)$productId);
        $product->method('isVisibleInCatalog')->willReturn(true);
        $product->method('isVisibleInSiteVisibility')->willReturn($isVisible);

        return $product;
    }
}
