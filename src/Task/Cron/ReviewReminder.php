<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Task\Cron;

use Infrangible\Task\Cron\Base;
use Infrangible\OrderReviewReminder\Traits\Task;

/**
 * The cron job task_order_review_reminder, which sends the reminders that are due.
 */
class ReviewReminder extends Base
{
    use Task;
}
