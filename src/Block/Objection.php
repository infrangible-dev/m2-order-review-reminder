<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Block;

use FeWeDev\Base\Variables;
use Magento\Framework\View\Element\Template;

/**
 * The form with which customers end the mails.
 */
class Objection extends Template
{
    /**
     * @param Template\Context $context
     * @param Variables $variables
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(Template\Context $context, protected Variables $variables, array $data = [])
    {
        parent::__construct($context, $data);
    }

    /**
     * Returns a parameter of the link.
     *
     * @param string $name
     *
     * @return string
     */
    public function getParameter(string $name): string
    {
        return $this->variables->stringValueOrDefault($this->getRequest()->getParam($name));
    }
}
