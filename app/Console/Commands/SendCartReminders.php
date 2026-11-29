<?php

namespace App\Console\Commands;

use App\Services\New\CartReminderService;
use Illuminate\Console\Command;

class SendCartReminders extends Command
{
    protected $signature = 'carts:send-reminders';

    protected $description = 'Email consent-based reminders to customers who left items in their cart';

    public function handle(CartReminderService $cartReminderService): int
    {
        $result = $cartReminderService->sendDueReminders();
        $this->info("Cart reminders sent: {$result['sent']}, failed: {$result['failed']}");

        return self::SUCCESS;
    }
}
