<?php

namespace App\Console\Commands;

use App\Services\New\VipMembershipService;
use Illuminate\Console\Command;

class SendBirthdayOffers extends Command
{
    protected $signature = 'customers:send-birthday-offers';

    protected $description = 'Create a one-time birthday coupon for customers whose birthday is today and email it';

    public function handle(VipMembershipService $vipMembershipService): int
    {
        $result = $vipMembershipService->sendBirthdayOffers();
        $this->info("Birthday offers sent: {$result['sent']}, failed: {$result['failed']}");

        return self::SUCCESS;
    }
}
