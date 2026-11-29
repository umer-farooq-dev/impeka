<?php

namespace Modules\AI\app\Services\New;

use App\Models\ExchangeRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\RefundRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\AI\AIProviders\AIProviderManager;
use Modules\AI\app\Models\AiChatMessage;
use Modules\AI\app\Models\AiChatSession;
use Throwable;

/**
 * Numbers for the admin insights page come straight from the database; the AI is only
 * used to put them into words or draft marketing copy for a person to review.
 */
class BusinessInsightService
{
    public const PERIOD_DAYS = 30;

    public const MARKETING_CHANNELS = ['instagram', 'email', 'whatsapp'];

    private const TOP_PRODUCT_LIMIT = 5;

    private const INVENTORY_LIMIT = 20;

    private const RECENT_CHAT_LIMIT = 15;

    private const DELIVERED = 'delivered';

    public function __construct(private readonly AIProviderManager $providerManager) {}

    public function isAiAvailable(): bool
    {
        try {
            $this->providerManager->getActiveAIProvider();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /** @return array{current: array, previous: array, top_products: Collection} */
    public function getBusinessSummary(): array
    {
        $now = now();
        $currentStart = $now->copy()->subDays(self::PERIOD_DAYS);
        $previousStart = $currentStart->copy()->subDays(self::PERIOD_DAYS);

        return [
            'current' => $this->periodFigures(from: $currentStart, to: $now),
            'previous' => $this->periodFigures(from: $previousStart, to: $currentStart),
            'top_products' => DB::table('order_details')
                ->join('orders', 'orders.id', '=', 'order_details.order_id')
                ->leftJoin('products', 'products.id', '=', 'order_details.product_id')
                ->where('orders.created_at', '>=', $currentStart)
                ->whereNotIn('orders.order_status', ['canceled', 'failed'])
                ->groupBy('order_details.product_id', 'products.name')
                ->orderByDesc(DB::raw('SUM(order_details.qty)'))
                ->limit(self::TOP_PRODUCT_LIMIT)
                ->get(['order_details.product_id', 'products.name', DB::raw('SUM(order_details.qty) as quantity'), DB::raw('SUM(order_details.qty * order_details.price) as revenue')]),
        ];
    }

    /** Products running low against the last 30 days of demand, with a suggested reorder quantity. */
    public function getInventoryInsights(): Collection
    {
        $sold = DB::table('order_details')
            ->join('orders', 'orders.id', '=', 'order_details.order_id')
            ->where('orders.created_at', '>=', now()->subDays(self::PERIOD_DAYS))
            ->whereNotIn('orders.order_status', ['canceled', 'failed', 'returned'])
            ->groupBy('order_details.product_id')
            ->selectRaw('order_details.product_id as product_id, SUM(order_details.qty) as sold_qty')
            ->pluck('sold_qty', 'product_id');

        $stockLimit = (int) (getWebConfig(name: 'stock_limit') ?? 0);

        return Product::query()
            ->withoutGlobalScopes()
            ->where('product_type', 'physical')
            ->where('status', 1)
            ->get(['id', 'name', 'current_stock', 'added_by'])
            ->map(function (Product $product) use ($sold): array {
                $soldQty = (int) ($sold[$product->id] ?? 0);
                $dailyDemand = $soldQty / self::PERIOD_DAYS;
                $stock = (int) $product->current_stock;

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'stock' => $stock,
                    'sold_30_days' => $soldQty,
                    'days_of_cover' => $dailyDemand > 0 ? (int) floor($stock / $dailyDemand) : null,
                    'suggested_reorder' => max(0, $soldQty - $stock),
                ];
            })
            ->filter(fn (array $row): bool => $row['stock'] <= $stockLimit || ($row['days_of_cover'] !== null && $row['days_of_cover'] < self::PERIOD_DAYS))
            ->sortBy(fn (array $row): int => $row['days_of_cover'] ?? -1)
            ->take(self::INVENTORY_LIMIT)
            ->values();
    }

    /** @return array{sessions: int, messages: int, tools: array<string, int>, recent: Collection} */
    public function getAssistantUsage(): array
    {
        $since = now()->subDays(self::PERIOD_DAYS);
        $tools = [];

        AiChatMessage::query()
            ->where('role', 'assistant')
            ->where('created_at', '>=', $since)
            ->whereNotNull('meta')
            ->select('meta')
            ->chunk(500, function ($messages) use (&$tools): void {
                foreach ($messages as $message) {
                    $meta = is_array($message->meta) ? $message->meta : (json_decode((string) $message->meta, true) ?: []);
                    foreach ((array) ($meta['tools_used'] ?? []) as $tool) {
                        $tools[$tool] = ($tools[$tool] ?? 0) + 1;
                    }
                }
            });
        arsort($tools);

        return [
            'sessions' => AiChatSession::query()->where('created_at', '>=', $since)->count(),
            'messages' => AiChatMessage::query()->where('created_at', '>=', $since)->count(),
            'tools' => $tools,
            'recent' => AiChatSession::query()->latest('last_activity_at')->limit(self::RECENT_CHAT_LIMIT)->get(['id', 'customer_id', 'guest_id', 'title', 'locale', 'last_activity_at']),
        ];
    }

    public function writeSummary(array $summary, array $inventory, string $language): string
    {
        $figures = json_encode([
            'period_days' => self::PERIOD_DAYS,
            'currency' => getCurrencyCode(),
            'last_period' => $summary['current'],
            'period_before' => $summary['previous'],
            'top_products' => $summary['top_products'],
            'low_stock' => array_slice($inventory, 0, 5),
        ]);

        return $this->providerManager->generate(
            prompt: "You are a business analyst for an online fashion store. Using ONLY these figures, write 4 to 6 short plain-text sentences in {$language} for the owner: how sales changed, what sells best, refund and exchange levels, and which items need restocking. Do not invent numbers or causes. Amounts are in USD base values; mention them as approximate. Figures: {$figures}",
            options: ['section' => 'business_summary'],
        );
    }

    public function draftMarketing(Product $product, string $channel, string $tone, string $language): string
    {
        $details = json_encode([
            'name' => $product->name,
            'description' => mb_substr(trim(strip_tags((string) $product->details)), 0, 600),
            'material' => $product->material,
            'url' => route('product', ['slug' => $product->slug]),
        ]);
        $format = [
            'instagram' => 'an Instagram caption (max 2 short paragraphs, then 5 relevant hashtags)',
            'email' => 'a marketing email with a subject line and a short body (max 120 words)',
            'whatsapp' => 'a short WhatsApp broadcast message (max 60 words, no hashtags)',
        ][$channel] ?? 'a short marketing message';

        return $this->providerManager->generate(
            prompt: "Write {$format} in {$language} for a luxury women's fashion brand, in a {$tone} tone. Use only these product facts, invent no discounts, prices or claims, and avoid pressure tactics. Product: {$details}",
            options: ['section' => 'marketing_draft'],
        );
    }

    private function periodFigures(mixed $from, mixed $to): array
    {
        $orders = Order::query()->whereBetween('created_at', [$from, $to]);

        return [
            'orders' => (clone $orders)->count(),
            'delivered_orders' => (clone $orders)->where('order_status', self::DELIVERED)->count(),
            'canceled_orders' => (clone $orders)->where('order_status', 'canceled')->count(),
            'revenue' => round((float) (clone $orders)->whereNotIn('order_status', ['canceled', 'failed'])->sum('order_amount'), 2),
            'refund_requests' => RefundRequest::query()->whereBetween('created_at', [$from, $to])->count(),
            'exchange_requests' => ExchangeRequest::query()->whereBetween('created_at', [$from, $to])->count(),
        ];
    }
}
