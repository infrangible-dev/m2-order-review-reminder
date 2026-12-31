<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Model\Config\Source;

use FeWeDev\Base\Variables;
use Magento\CheckoutAgreements\Model\ResourceModel\Agreement\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The agreements of the checkout.
 */
class Agreement implements OptionSourceInterface
{
    /**
     * @param CollectionFactory $collectionFactory
     * @param Variables $variables
     */
    public function __construct(protected CollectionFactory $collectionFactory, protected Variables $variables)
    {
    }

    /**
     * Returns the options.
     *
     * @return array
     * @phpstan-return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => '']];

        foreach ($this->collectionFactory->create()->getItems() as $agreement) {
            $options[] = [
                'value' => $this->variables->stringValueOrDefault($agreement->getData('agreement_id')),
                'label' => $this->variables->stringValueOrDefault($agreement->getData('name'))
            ];
        }

        return $options;
    }
}
