<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Helper;

use DateTime;
use DateTimeZone;
use Exception;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;

/**
 * Settings of the requests for reviews.
 */
class Data
{
    private const CONFIG_PATH = 'infrangible_orderreviewreminder/';

    /**
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(protected Stores $storeHelper, protected Variables $variables)
    {
    }

    /**
     * Tells whether the mails are enabled in the store.
     *
     * @param int $storeId
     *
     * @return bool
     */
    public function isEnabled(int $storeId): bool
    {
        return $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'general/enabled', false, $storeId);
    }

    /**
     * Tells whether Magento sends mails in the store.
     *
     * Magento reads this setting in the scope of the current store, which is the default one while the task runs.
     *
     * @param int $storeId
     *
     * @return bool
     */
    public function isMailEnabled(int $storeId): bool
    {
        return ! $this->storeHelper->getDefaultConfigFlag('system/smtp/disable') &&
            ! $this->storeHelper->getStoreConfigFlag('system/smtp/disable', false, $storeId);
    }

    /**
     * Returns the beginning of the first day whose orders get a mail, in UTC, or null without a valid date.
     *
     * @param int $storeId
     *
     * @return string|null
     */
    public function getOrdersFrom(int $storeId): ?string
    {
        $value = $this->getValue('general/orders_from', $storeId);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $timezone = $this->variables->stringValue(
            $this->storeHelper->getStoreConfig('general/locale/timezone', 'UTC', false, $storeId)
        );

        try {
            $date = new DateTime($value, new DateTimeZone($timezone));
        } catch (Exception) {
            return null;
        }

        $date->setTimezone(new DateTimeZone('UTC'));

        return $date->format('Y-m-d H:i:s');
    }

    /**
     * Returns the codes of the order statuses whose orders get a mail.
     *
     * @param int $storeId
     *
     * @return string[]
     */
    public function getOrderStatuses(int $storeId): array
    {
        return $this->getValues('general/order_status', $storeId);
    }

    /**
     * Returns the sender of the mails, one of the store email addresses.
     *
     * @param int $storeId
     *
     * @return string
     */
    public function getSender(int $storeId): string
    {
        $sender = $this->getValue('general/sender', $storeId);

        return $sender === '' ? 'general' : $sender;
    }

    /**
     * Returns the ID of the agreement that allows the mails.
     *
     * @param int $storeId
     *
     * @return int 0 without agreement
     */
    public function getAgreementId(int $storeId): int
    {
        return (int)$this->getValue('general/agreement', $storeId);
    }

    /**
     * Returns the number of days between the shipment and the mail.
     *
     * @param int $storeId
     *
     * @return int
     */
    public function getDays(int $storeId): int
    {
        return (int)$this->getValue('general/days', $storeId);
    }

    /**
     * Returns the template of the mail.
     *
     * @param int $storeId
     *
     * @return string
     */
    public function getTemplate(int $storeId): string
    {
        return $this->getValue('general/template', $storeId);
    }

    /**
     * Returns a setting as string.
     *
     * @param string $path
     * @param int $storeId
     *
     * @return string
     */
    private function getValue(string $path, int $storeId): string
    {
        return trim(
            $this->variables->stringValue(
                $this->storeHelper->getStoreConfig(self::CONFIG_PATH . $path, '', false, $storeId)
            )
        );
    }

    /**
     * Returns the selected values of a setting.
     *
     * @param string $path
     * @param int $storeId
     *
     * @return string[]
     */
    private function getValues(string $path, int $storeId): array
    {
        return array_values(
            array_filter(
                $this->storeHelper->getExplodedConfigValues(self::CONFIG_PATH . $path, ',', $storeId),
                static fn (string $value): bool => $value !== ''
            )
        );
    }
}
