<?php

namespace App\Services\New;

use App\Mail\CartReminderMail;
use App\Models\Cart;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Consent-based abandoned cart reminders: only signed-in customers whose email is on the
 * newsletter list, at most one reminder per cart change, and only after the set waiting time.
 */
class CartReminderService
{
    public const SETTING_KEY = 'abandoned_cart_reminder_setup';

    public const DEFAULT_SETTINGS = [
        'status' => 0,
        'delay_hours' => 24,
        'subject' => 'You left something in your cart',
        'message' => 'The items you picked are still waiting for you. Complete your order before they sell out.',
    ];

    private const MAX_AGE_HOURS = 168;

    private const BATCH_LIMIT = 200;

    public function settings(): array
    {
        $stored = getWebConfig(name: self::SETTING_KEY);

        return array_merge(self::DEFAULT_SETTINGS, is_array($stored) ? $stored : []);
    }

    /** @return Collection<int, object{customer_id: int, last_activity: string, items: int}> */
    public function getDueCarts(): Collection
    {
        $delayHours = max(1, (int) $this->settings()['delay_hours']);

        return Cart::query()
            ->select('carts.customer_id', DB::raw('MAX(carts.updated_at) as last_activity'), DB::raw('COUNT(*) as items'))
            ->join('users', 'users.id', '=', 'carts.customer_id')
            ->join('subscriptions', 'subscriptions.email', '=', 'users.email')
            ->leftJoin('cart_reminders', 'cart_reminders.customer_id', '=', 'carts.customer_id')
            ->where('carts.is_guest', 0)
            ->where('users.is_active', 1)
            ->groupBy('carts.customer_id', 'cart_reminders.sent_at')
            ->havingRaw('MAX(carts.updated_at) <= ?', [now()->subHours($delayHours)])
            ->havingRaw('MAX(carts.updated_at) >= ?', [now()->subHours(self::MAX_AGE_HOURS)])
            ->havingRaw('(cart_reminders.sent_at IS NULL OR cart_reminders.sent_at < MAX(carts.updated_at))')
            ->limit(self::BATCH_LIMIT)
            ->get();
    }

    /** @return array{sent: int, failed: int} */
    public function sendDueReminders(): array
    {
        $settings = $this->settings();

        if (! $settings['status']) {
            return ['sent' => 0, 'failed' => 0];
        }

        $sent = 0;
        $failed = 0;

        foreach ($this->getDueCarts() as $cart) {
            $customer = User::query()->find($cart->customer_id);

            if ($customer === null || blank($customer->email)) {
                continue;
            }

            try {
                Mail::to($customer->email)->send(new CartReminderMail(
                    customerName: trim($customer->f_name.' '.$customer->l_name),
                    subjectLine: (string) $settings['subject'],
                    reminderText: (string) $settings['message'],
                    itemCount: (int) $cart->items,
                ));
                DB::table('cart_reminders')->updateOrInsert(['customer_id' => $customer->id], ['sent_at' => now()]);
                $sent++;
            } catch (Throwable $exception) {
                $failed++;
                Log::warning('Cart reminder email failed', ['customer_id' => $customer->id, 'error' => $exception->getMessage()]);
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }
}
