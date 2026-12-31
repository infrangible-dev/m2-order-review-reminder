<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Controller\Objection;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

/**
 * The page of the link in the mails. It asks for a confirmation, as some mail programs open all links of a mail.
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param PageFactory $pageFactory
     */
    public function __construct(protected PageFactory $pageFactory)
    {
    }

    /**
     * Shows the page.
     *
     * @return Page
     */
    public function execute(): Page
    {
        $page = $this->pageFactory->create();

        $page->getConfig()->getTitle()->set(__('Requests for Reviews')->render());
        $page->getConfig()->setRobots('NOINDEX,NOFOLLOW');

        return $page;
    }
}
