<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Model;

use DateTime;
use Exception;
use IntlDateFormatter;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilderFactory;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Sales\Model\Order;
use Magento\Store\Model\App\Emulation;

/**
 * Asks the customer of an order for reviews, in the language of the store of the order.
 */
class Mail
{
    /**
     * @param TransportBuilderFactory $transportBuilderFactory
     * @param TimezoneInterface $timezone
     * @param Emulation $appEmulation
     * @param Products $products
     * @param Objection $objection
     */
    public function __construct(
        protected TransportBuilderFactory $transportBuilderFactory,
        protected TimezoneInterface $timezone,
        protected Emulation $appEmulation,
        protected Products $products,
        protected Objection $objection
    ) {
    }

    /**
     * Sends the mail.
     *
     * @param Order $order
     * @param Product[] $products
     * @param string $template
     * @param string $sender
     *
     * @return void
     * @throws Exception
     */
    public function send(Order $order, array $products, string $template, string $sender): void
    {
        $storeId = (int)$order->getStoreId();

        $transportBuilder = $this->transportBuilderFactory->create();

        $transportBuilder->setTemplateIdentifier($template);
        $transportBuilder->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId]);
        $transportBuilder->setTemplateVars($this->getVariables($order, $products, $storeId));
        $transportBuilder->setFromByScope($sender, $storeId);
        $transportBuilder->addTo((string)$order->getCustomerEmail(), $order->getCustomerName());

        $transportBuilder->getTransport()->sendMessage();
    }

    /**
     * Returns the variables of the template, formatted for the store of the order.
     *
     * @param Order $order
     * @param Product[] $products
     * @param int $storeId
     *
     * @return array
     * @phpstan-return array<string, mixed>
     * @throws Exception
     */
    private function getVariables(Order $order, array $products, int $storeId): array
    {
        $this->appEmulation->startEnvironmentEmulation($storeId, Area::AREA_FRONTEND, true);

        try {
            return [
                'order'         => $order,
                'store'         => $order->getStore(),
                'products_html' => $this->products->getHtml($products),
                'request'       => [
                    'customer_name' => $order->getCustomerName(),
                    'order_date'    => $this->timezone->formatDateTime(
                        new DateTime((string)$order->getCreatedAt()),
                        IntlDateFormatter::LONG,
                        IntlDateFormatter::NONE
                    ),
                    'objection_url' => $this->objection->getUrl($order)
                ]
            ];
        } finally {
            $this->appEmulation->stopEnvironmentEmulation();
        }
    }
}
