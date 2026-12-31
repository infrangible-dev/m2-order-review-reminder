<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Console\Command;

use Infrangible\Task\Console\Command\Task;

/**
 * The command task:order_review_reminder, which sends the reminders that are due.
 */
class ReviewReminder extends Task
{
    use \Infrangible\OrderReviewReminder\Traits\Task;

    /**
     * Returns the class of the script that runs the task.
     *
     * @return string
     */
    protected function getClassName(): string
    {
        return Script\ReviewReminder::class;
    }

    /**
     * Returns the description of the command.
     *
     * @return string
     */
    protected function getCommandDescription(): string
    {
        return 'Send requests for reviews of orders';
    }
}
