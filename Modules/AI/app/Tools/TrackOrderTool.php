<?php

namespace Modules\AI\app\Tools;

use App\Models\Order;
use App\Services\New\OrderService;
use App\Services\New\OrderStatusHistoryService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Modules\AI\app\Services\ShoppingAssistant\AssistantCapabilityService;

class TrackOrderTool implements Tool
{
    private const RECENT_ORDER_LIMIT = 3;

    private const STEP_LABELS = [
        'order_placed' => 'Order placed',
        'order_confirmed' => 'Order confirmed',
        'preparing_for_shipment' => 'Preparing for shipment',
        'quality_check' => 'Quality check',
        'order_packed' => 'Order packed',
        'order_shipped' => 'Order shipped',
        'order_is_on_the_way' => 'On the way',
        'order_delivered' => 'Delivered',
        'order_returned' => 'Returned',
        'order_failed' => 'Delivery failed',
        'order_canceled' => 'Canceled',
    ];

    public function __construct(
        private readonly OrderService $orderService,
        private readonly OrderStatusHistoryService $orderStatusHistoryService,
        private readonly AssistantCapabilityService $capabilityService,
    ) {}

    public function name(): string
    {
        return 'track_order';
    }

    public function description(): string
    {
        return 'Look up the real status of the customer\'s order (placed, confirmed, packed, shipped, on the way, delivered). '
            .'Signed-in customers: call with order_id, or with no arguments to get their latest orders. '
            .'Guests: you MUST ask for both the order ID and the phone number used on the order before calling. '
            .'Never guess a status or delivery date; report only what this tool returns.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'order_id' => $schema->string()->description('Order ID the customer gave (digits only). Optional for signed-in customers.'),
            'phone' => $schema->string()->description('Phone number used on the order. Required for guests.'),
        ];
    }

    public function handle(Request $request): string
    {
        $orderId = preg_replace('/\D/', '', (string) $request->string('order_id'));
        $phone = trim((string) $request->string('phone'));
        $customer = $this->capabilityService->currentCustomer();

        if ($customer !== null) {
            $orders = $orderId !== ''
                ? array_filter([$this->orderService->findByDetailCustomer(id: $orderId, customerId: (int) $customer->getAuthIdentifier())])
                : Order::query()->where('customer_id', $customer->getAuthIdentifier())->where('is_guest', 0)
                    ->where('order_type', OrderService::ORDER_TYPE_DEFAULT)->latest('id')->limit(self::RECENT_ORDER_LIMIT)->get()->all();
        } else {
            if ($orderId === '' || $phone === '') {
                return json_encode(['status' => 'needs_details', 'message' => 'Ask the customer for their order ID and the phone number used on the order.']);
            }

            $order = $this->orderService->findBy(params: ['id' => $orderId, 'order_type' => OrderService::ORDER_TYPE_DEFAULT]);
            $orders = $order !== null && $this->orderService->matchesGuestPhone(order: $order, phoneNumber: $phone) ? [$order] : [];
        }

        if ($orders === []) {
            return json_encode(['status' => 'not_found', 'message' => 'No matching order was found. Ask the customer to check the order ID and phone number, or contact support.']);
        }

        return json_encode([
            'status' => 'found',
            'track_page' => route('track-order.index'),
            'orders' => array_values(array_map(fn (Order $order): array => $this->format($order), $orders)),
        ]);
    }

    private function format(Order $order): array
    {
        $timeline = $this->orderStatusHistoryService->getTrackingTimeline(orderId: $order->id, orderPlacedAt: $order->created_at, isOrderOnlyDigital: false);

        return [
            'order_id' => $order->id,
            'placed_on' => $order->created_at?->toDateString(),
            'status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'expected_delivery_date' => $order->expected_delivery_date ?? null,
            'courier' => $order->delivery_service_name ?: null,
            'tracking_id' => $order->third_party_delivery_tracking_id ?: null,
            'steps' => array_values(array_map(fn (array $step): array => [
                'step' => self::STEP_LABELS[$step['key']] ?? $step['key'],
                'done' => (bool) $step['status'],
                'date' => $step['date_time'] ? (string) $step['date_time'] : null,
            ], $timeline['history'])),
        ];
    }
}
