<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Model\ResourceModel;

use Exception;
use FeWeDev\Base\Variables;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Sales\Model\Order;

/**
 * Reads the orders whose customers can be asked, and stores the sent mails and the objections.
 */
class Reminder
{
    private const TABLE = 'infrangible_order_review_reminder';

    private const OBJECTION_TABLE = 'infrangible_order_review_reminder_objection';

    /** States whose orders get no mail. */
    private const EXCLUDED_STATES = [Order::STATE_CANCELED, Order::STATE_CLOSED, Order::STATE_HOLDED];

    /**
     * @param ResourceConnection $resourceConnection
     * @param Variables $variables
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the IDs of the next orders whose customers can be asked: they agreed and did not object later.
     *
     * @param int $storeId
     * @param int $agreementId
     * @param string[] $statuses
     * @param string $from
     * @param string $shippedUntil time of the last shipment, or of the order if nothing was shipped
     * @param int $afterOrderId
     * @param int $limit
     *
     * @return int[]
     */
    public function getOrderIds(
        int $storeId,
        int $agreementId,
        array $statuses,
        string $from,
        string $shippedUntil,
        int $afterOrderId,
        int $limit
    ): array {
        $connection = $this->getConnection();

        $select = $connection->select();

        $select->from(['sales_order' => $this->getSalesTable('sales_order')], ['entity_id']);
        $select->join(
            ['consent' => $this->getSalesTable('infrangible_checkoutagreement_consent')],
            $connection->quoteInto(
                'consent.order_id = sales_order.entity_id AND consent.is_agreed = 1 AND consent.agreement_id = ?',
                $agreementId
            ),
            []
        );
        $select->joinLeft(
            ['shipment' => $this->getSalesTable('sales_shipment')],
            'shipment.order_id = sales_order.entity_id',
            []
        );
        $select->joinLeft(
            ['reminder' => $this->getSalesTable(self::TABLE)],
            'reminder.order_id = sales_order.entity_id',
            []
        );
        $select->joinLeft(
            ['objection' => $this->getSalesTable(self::OBJECTION_TABLE)],
            'objection.email = LOWER(sales_order.customer_email)',
            []
        );
        $select->where('sales_order.entity_id > ?', $afterOrderId);
        $select->where('sales_order.store_id = ?', $storeId);
        $select->where('sales_order.created_at >= ?', $from);
        $select->where('sales_order.status IN (?)', $statuses);
        $select->where('sales_order.state NOT IN (?)', self::EXCLUDED_STATES);
        $select->where('reminder.reminder_id IS NULL');
        $select->where('objection.objection_id IS NULL');
        $select->group('sales_order.entity_id');
        $select->having('COALESCE(MAX(shipment.created_at), MAX(sales_order.created_at)) <= ?', $shippedUntil);
        $select->order('sales_order.entity_id ASC');
        $select->limit($limit);

        return array_map($this->variables->intValue(...), array_values($connection->fetchCol($select)));
    }

    /**
     * Marks an order as finished, if sending its mail succeeds.
     *
     * The mark is written first and only kept if the mail was sent, so that a mail that cannot be marked is not sent
     * again and again.
     *
     * @param int $orderId
     * @param callable $send
     *
     * @phpstan-param callable(): void $send
     *
     * @return void
     * @throws Exception
     */
    public function markSent(int $orderId, callable $send): void
    {
        $connection = $this->getConnection();

        $connection->beginTransaction();

        try {
            $connection->insert(
                $this->getSalesTable(self::TABLE),
                ['order_id' => $orderId, 'sent_at' => gmdate('Y-m-d H:i:s')]
            );

            $send();

            $connection->commit();
        } catch (Exception $exception) {
            $connection->rollBack();

            throw $exception;
        }
    }

    /**
     * Saves that the customer of an order wants no further mails.
     *
     * @param int $orderId
     *
     * @return void
     */
    public function saveObjection(int $orderId): void
    {
        $connection = $this->getConnection();

        $select = $connection->select();

        $select->from($this->getSalesTable('sales_order'), ['customer_email']);
        $select->where('entity_id = ?', $orderId);

        $email = mb_strtolower($this->variables->stringValueOrDefault($connection->fetchOne($select)));

        if ($email !== '') {
            $connection->insertOnDuplicate($this->getSalesTable(self::OBJECTION_TABLE), ['email' => $email], ['email']);
        }
    }

    /**
     * Returns the name of a table of the orders.
     *
     * @param string $name
     *
     * @return string
     */
    private function getSalesTable(string $name): string
    {
        return $this->resourceConnection->getTableName($name, 'sales');
    }

    /**
     * Returns the connection of the orders.
     *
     * @return AdapterInterface
     */
    private function getConnection(): AdapterInterface
    {
        return $this->resourceConnection->getConnection('sales');
    }
}
