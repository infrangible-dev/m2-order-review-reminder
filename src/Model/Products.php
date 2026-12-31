<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Product as ProductHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\Escaper;
use Magento\Sales\Model\Order;

/**
 * The products of an order that can be reviewed.
 */
class Products
{
    /**
     * @param ProductHelper $productHelper
     * @param Escaper $escaper
     * @param Variables $variables
     */
    public function __construct(
        protected ProductHelper $productHelper,
        protected Escaper $escaper,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the products that still have a page in the shop, without the ones that were canceled or refunded.
     *
     * @param Order $order
     *
     * @return Product[]
     */
    public function getProducts(Order $order): array
    {
        $products = [];

        foreach ($order->getAllVisibleItems() as $item) {
            $productId = $this->variables->intValue($item->getProductId() ?? 0);
            $quantity = (float)$item->getQtyOrdered() - (float)$item->getQtyCanceled() - (float)$item->getQtyRefunded();

            if ($productId === 0 || $quantity <= 0 || array_key_exists($productId, $products)) {
                continue;
            }

            $product = $this->productHelper->loadProduct($productId, $this->variables->intValue($order->getStoreId()));

            if ($product->getId() && $product->isVisibleInCatalog() && $product->isVisibleInSiteVisibility()) {
                $products[ $productId ] = $product;
            }
        }

        return array_values($products);
    }

    /**
     * Returns the list of the products with links to their reviews.
     *
     * @param Product[] $products
     *
     * @return string
     */
    public function getHtml(array $products): string
    {
        return sprintf('<ul>%s</ul>', implode('', array_map($this->getProductHtml(...), $products)));
    }

    /**
     * Returns the link of a product.
     *
     * @param Product $product
     *
     * @return string
     */
    private function getProductHtml(Product $product): string
    {
        return sprintf(
            '<li><a href="%s">%s</a></li>',
            $this->escaper->escapeUrl($product->getProductUrl() . '#reviews'),
            $this->variables->stringValueOrDefault(
                $this->escaper->escapeHtml($this->variables->stringValueOrDefault($product->getName()))
            )
        );
    }
}
