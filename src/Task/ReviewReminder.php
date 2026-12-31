<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Task;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Order as OrderHelper;
use Infrangible\Core\Helper\Registry;
use Infrangible\Core\Helper\Stores;
use Infrangible\OrderReviewReminder\Helper\Data;
use Infrangible\OrderReviewReminder\Model\Mail;
use Infrangible\OrderReviewReminder\Model\Products;
use Infrangible\OrderReviewReminder\Model\ResourceModel\Reminder;
use Infrangible\SimpleMail\Model\MailFactory;
use Infrangible\Task\Helper\Data as TaskHelper;
use Infrangible\Task\Model\ResourceModel\RunFactory as RunResourceFactory;
use Infrangible\Task\Model\RunFactory;
use Infrangible\Task\Task\Base;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Sales\Model\Order;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\Store;
use Psr\Log\LoggerInterface;

/**
 * Asks customers for reviews some days after their order was shipped.
 *
 * Runs for all stores (admin store) or for the store of the run. In test mode, it only logs the mails.
 */
class ReviewReminder extends Base
{
    private const BATCH_SIZE = 100;

    private const SECONDS_PER_DAY = 86400;

    /** @var bool */
    private bool $emptyRun = true;

    /**
     * @param File $file
     * @param Registry $registryHelper
     * @param TaskHelper $helper
     * @param LoggerInterface $logging
     * @param DirectoryList $directoryList
     * @param RunFactory $runFactory
     * @param RunResourceFactory $runResourceFactory
     * @param MailFactory $mailFactory
     * @param Variables $variables
     * @param Stores $storeHelper
     * @param OrderHelper $orderHelper
     * @param Data $reminderHelper
     * @param Reminder $reminderResource
     * @param Products $products
     * @param Mail $mail
     * @param Emulation $appEmulation
     */
    public function __construct(
        File $file,
        Registry $registryHelper,
        TaskHelper $helper,
        LoggerInterface $logging,
        DirectoryList $directoryList,
        RunFactory $runFactory,
        RunResourceFactory $runResourceFactory,
        MailFactory $mailFactory,
        protected Variables $variables,
        protected Stores $storeHelper,
        protected OrderHelper $orderHelper,
        protected Data $reminderHelper,
        protected Reminder $reminderResource,
        protected Products $products,
        protected Mail $mail,
        protected Emulation $appEmulation
    ) {
        parent::__construct(
            $file,
            $registryHelper,
            $helper,
            $logging,
            $directoryList,
            $runFactory,
            $runResourceFactory,
            $mailFactory
        );
    }

    /**
     * Ends the store emulation of the console, which would keep the mails from using the language of their store.
     *
     * @return void
     */
    protected function prepare(): void
    {
        $this->emptyRun = true;

        $this->appEmulation->stopEnvironmentEmulation();
    }

    /**
     * Sends the mails of the stores.
     *
     * @return bool false if a mail could not be sent or the settings of a store are incomplete
     * @throws NoSuchEntityException
     */
    protected function runTask(): bool
    {
        $result = true;

        foreach ($this->getStoreIds() as $storeId) {
            $result = $this->processStore($storeId) && $result;
        }

        return $result;
    }

    /**
     * Does nothing after the run.
     *
     * @param bool $success
     *
     * @return void
     */
    protected function dismantle(bool $success): void // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock
    {
        // every mail is finished when it is sent, there is nothing to clean up
    }

    /**
     * Tells whether no mail was due.
     *
     * @return bool
     */
    public function isEmptyRun(): bool
    {
        return $this->emptyRun;
    }

    /**
     * Returns the IDs of the stores of the run.
     *
     * @return int[]
     * @throws NoSuchEntityException
     */
    private function getStoreIds(): array
    {
        if ($this->getStoreCode() !== 'admin') {
            return [$this->variables->intValue($this->storeHelper->getStore($this->getStoreCode())->getId())];
        }

        return array_map(
            fn (Store $store): int => $this->variables->intValue($store->getId()),
            array_values($this->storeHelper->getStores())
        );
    }

    /**
     * Sends the mails of a store.
     *
     * @param int $storeId
     *
     * @return bool
     */
    private function processStore(int $storeId): bool
    {
        if (! $this->reminderHelper->isEnabled($storeId)) {
            $this->logging->debug(sprintf('Requests for reviews are disabled in the store with ID: %d', $storeId));

            return true;
        }

        if (! $this->reminderHelper->isMailEnabled($storeId)) {
            $this->logging->error(
                sprintf('Magento is set to send no mails in the store with ID: %d, so nobody is asked', $storeId)
            );

            return false;
        }

        $from = $this->reminderHelper->getOrdersFrom($storeId);
        $agreementId = $this->reminderHelper->getAgreementId($storeId);
        $statuses = $this->reminderHelper->getOrderStatuses($storeId);
        $days = $this->reminderHelper->getDays($storeId);

        if ($from === null || $agreementId === 0 || $statuses === [] || $days <= 0) {
            $this->logging->error(
                sprintf(
                    'The requests for reviews of the store with ID: %d need the date of the first orders, ' .
                    'an agreement, an order status and a number of days',
                    $storeId
                )
            );

            return false;
        }

        $result = true;
        $orderId = 0;

        do {
            $orderIds = $this->reminderResource->getOrderIds(
                $storeId,
                $agreementId,
                $statuses,
                $from,
                gmdate('Y-m-d H:i:s', time() - $days * self::SECONDS_PER_DAY),
                $orderId,
                self::BATCH_SIZE
            );

            foreach ($orderIds as $orderId) {
                $result = $this->processOrder($orderId, $storeId) && $result;
            }
        } while (count($orderIds) === self::BATCH_SIZE);

        return $result;
    }

    /**
     * Asks the customer of an order.
     *
     * @param int $orderId
     * @param int $storeId
     *
     * @return bool false if the mail could not be sent
     */
    private function processOrder(int $orderId, int $storeId): bool
    {
        $this->emptyRun = false;

        $order = $this->orderHelper->loadOrder($orderId);
        $number = $this->variables->stringValue($order->getIncrementId());
        $products = $this->products->getProducts($order);

        if ($this->isTest()) {
            $this->logging->info(
                sprintf('Would ask for reviews of %d product(s) of the order: %s', count($products), $number)
            );

            return true;
        }

        try {
            $this->reminderResource->markSent(
                $orderId,
                function () use ($order, $products, $storeId): void {
                    // an order without products that can be reviewed is only marked, so that it is not loaded again
                    if ($products !== []) {
                        $this->mail->send(
                            $order,
                            $products,
                            $this->reminderHelper->getTemplate($storeId),
                            $this->reminderHelper->getSender($storeId)
                        );
                    }
                }
            );
        } catch (Exception $exception) {
            $this->logging->error(
                sprintf(
                    'Could not ask for reviews of the order: %s because: %s',
                    $number,
                    $exception->getMessage()
                )
            );

            return false;
        }

        if ($products === []) {
            $this->logging->info(sprintf('No product can be reviewed of the order: %s', $number));

            return true;
        }

        $this->logging->info(
            sprintf('Asked for reviews of %d product(s) of the order: %s', count($products), $number)
        );

        $this->addComment($order);

        return true;
    }

    /**
     * Adds the mail to the comments of the order. An error does not matter, as the mail was sent.
     *
     * @param Order $order
     *
     * @return void
     */
    private function addComment(Order $order): void
    {
        try {
            $this->orderHelper->saveOrderHistory(
                $this->orderHelper->createOrderHistoryModel(
                    __('The customer was asked for a review by mail.')->render(),
                    $this->variables->stringValue($order->getStatus()),
                    $order,
                    true
                )
            );
        } catch (Exception $exception) {
            $this->logging->error(
                sprintf(
                    'Could not add the comment to the order: %s because: %s',
                    $this->variables->stringValue($order->getIncrementId()),
                    $exception->getMessage()
                )
            );
        }
    }
}
