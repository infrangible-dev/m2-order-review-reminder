<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderReviewReminder\Task\Cron\Execution;

use Infrangible\Task\Cron\Execution\Base;
use Infrangible\OrderReviewReminder\Traits\Task;

/**
 * Backend model of the cron expression of the task in the configuration.
 */
class ReviewReminder extends Base
{
    use Task;
}
