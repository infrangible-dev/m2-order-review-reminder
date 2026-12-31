<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Controller\Objection;

use FeWeDev\Base\Variables;
use Infrangible\OrderReviewReminder\Model\Objection;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;

/**
 * Saves that a customer wants no further mails.
 */
class Save implements HttpPostActionInterface
{
    /**
     * @param RequestInterface $request
     * @param RedirectFactory $redirectFactory
     * @param ManagerInterface $messageManager
     * @param Objection $objection
     * @param Variables $variables
     */
    public function __construct(
        protected RequestInterface $request,
        protected RedirectFactory $redirectFactory,
        protected ManagerInterface $messageManager,
        protected Objection $objection,
        protected Variables $variables
    ) {
    }

    /**
     * Saves the objection and returns to the home page.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $orderId = $this->request->getParam('order');
        $orderId = is_numeric($orderId) ? (int)$orderId : 0;

        $signature = $this->variables->stringValueOrDefault($this->request->getParam('signature'));

        if ($this->objection->isValid($orderId, $signature)) {
            $this->objection->save($orderId);

            $this->messageManager->addSuccessMessage(__('You will get no further requests for reviews.')->render());
        } else {
            $this->messageManager->addErrorMessage(__('This link is not valid.')->render());
        }

        return $this->redirectFactory->create()->setPath('/');
    }
}
