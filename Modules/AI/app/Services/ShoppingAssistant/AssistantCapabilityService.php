<?php

namespace Modules\AI\app\Services\ShoppingAssistant;

use Illuminate\Contracts\Auth\Authenticatable;

class AssistantCapabilityService
{
    public const SETTING_KEY = 'ai_assistant_capabilities';

    public const ORDER_TRACKING = 'order_tracking';

    public const PRODUCT_VERIFICATION = 'product_verification';

    public const STORE_HELP = 'store_help';

    public const STYLIST = 'stylist';

    public const CAPABILITIES = [self::ORDER_TRACKING, self::PRODUCT_VERIFICATION, self::STORE_HELP, self::STYLIST];

    public function settings(): array
    {
        $stored = getWebConfig(name: self::SETTING_KEY);

        return array_merge(array_fill_keys(self::CAPABILITIES, 1), is_array($stored) ? $stored : []);
    }

    public function isEnabled(string $capability): bool
    {
        return (bool) ($this->settings()[$capability] ?? false);
    }

    /** The signed-in customer on the website (session) or in the app (API token). */
    public function currentCustomer(): ?Authenticatable
    {
        return auth('customer')->user() ?? request()->user('api');
    }
}
