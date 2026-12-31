<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Model;

use FeWeDev\Base\Variables;
use Infrangible\OrderReviewReminder\Model\ResourceModel\Reminder;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Model\Order;

/**
 * The link in the mails with which customers end them. It works without login, so it is signed.
 */
class Objection
{
    /**
     * @param EncryptorInterface $encryptor
     * @param Reminder $reminderResource
     * @param Variables $variables
     */
    public function __construct(
        protected EncryptorInterface $encryptor,
        protected Reminder $reminderResource,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the link for an order.
     *
     * @param Order $order
     *
     * @return string
     * @throws NoSuchEntityException
     */
    public function getUrl(Order $order): string
    {
        $orderId = $this->variables->intValue($order->getId());

        return $order->getStore()->getUrl(
            'infrangible_orderreviewreminder/objection/index',
            ['order' => $orderId, 'signature' => $this->getSignature($orderId)]
        );
    }

    /**
     * Checks the signature of an order.
     *
     * @param int $orderId
     * @param string $signature
     *
     * @return bool
     */
    public function isValid(int $orderId, string $signature): bool
    {
        return $orderId > 0 && hash_equals($this->getSignature($orderId), $signature);
    }

    /**
     * Saves that the customer of an order wants no further mails.
     *
     * @param int $orderId
     *
     * @return void
     */
    public function save(int $orderId): void
    {
        $this->reminderResource->saveObjection($orderId);
    }

    /**
     * Returns the signature of an order.
     *
     * @param int $orderId
     *
     * @return string
     */
    private function getSignature(int $orderId): string
    {
        return $this->encryptor->hash('infrangible_order_review_reminder:' . $orderId);
    }
}
