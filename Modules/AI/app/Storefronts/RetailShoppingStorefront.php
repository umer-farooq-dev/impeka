<?php

namespace Modules\AI\app\Storefronts;

use App\Enums\BusinessModule;
use App\Services\New\CompleteTheLookService;
use App\Services\New\ProductRetailService;
use Laravel\Ai\Contracts\Tool;
use Modules\AI\app\Contracts\ShoppingStorefrontInterface;
use Modules\AI\app\PromptTemplates\ShoppingSystemTemplate;
use Modules\AI\app\Services\ShoppingAssistant\AssistantCapabilityService;
use Modules\AI\app\Tools\AddToCartTool;
use Modules\AI\app\Tools\CheckoutTool;
use Modules\AI\app\Tools\GetSimilarProductsTool;
use Modules\AI\app\Tools\ListBrandsTool;
use Modules\AI\app\Tools\ListVendorsTool;
use Modules\AI\app\Tools\RecallShownProductsTool;
use Modules\AI\app\Tools\SafeTool;
use Modules\AI\app\Tools\SearchOffersTool;
use Modules\AI\app\Tools\SearchProductsTool;
use Modules\AI\app\Tools\StoreHelpTool;
use Modules\AI\app\Tools\SuggestOutfitTool;
use Modules\AI\app\Tools\TrackOrderTool;
use Modules\AI\app\Tools\UpdateCartQuantityTool;
use Modules\AI\app\Tools\VerifyProductTool;

class RetailShoppingStorefront implements ShoppingStorefrontInterface
{
    private const OFFERS_GUIDANCE = <<<'GUIDANCE'
- search_offers: customer asks about deals, discounts, offers, sales, promotions, flash deals, featured deals, or "what's on sale". Returns products currently on promotion; optionally narrow with a keyword. Set deal_type to the campaign they name so results match that exact website page: deal_type="flash_deal" for FLASH DEALS (flash-deals page), deal_type="featured_deal" for FEATURED DEALS (featured-deal-products page). For any other "deals/discounts/sale/on offer" ask, use deal_type="general" (or omit) to return discounted/clearance products. These are DISTINCT — a featured-deal ask must NOT return flash-deal or general results, and vice versa. If a specific campaign returns nothing, say that campaign is not running right now and offer to show general deals instead.
GUIDANCE;

    public function __construct(
        private readonly SearchProductsTool $searchProductsTool,
        private readonly GetSimilarProductsTool $getSimilarProductsTool,
        private readonly AddToCartTool $addToCartTool,
        private readonly UpdateCartQuantityTool $updateCartQuantityTool,
        private readonly CheckoutTool $checkoutTool,
        private readonly RecallShownProductsTool $recallShownProductsTool,
        private readonly SearchOffersTool $searchOffersTool,
        private readonly ListVendorsTool $listVendorsTool,
        private readonly ListBrandsTool $listBrandsTool,
        private readonly ProductRetailService $productService,
        private readonly TrackOrderTool $trackOrderTool,
        private readonly VerifyProductTool $verifyProductTool,
        private readonly StoreHelpTool $storeHelpTool,
        private readonly SuggestOutfitTool $suggestOutfitTool,
        private readonly AssistantCapabilityService $capabilityService,
    ) {}

    public function businessModule(): string
    {
        return BusinessModule::RETAIL;
    }

    public function tools(): array
    {
        return array_map(fn (Tool $tool) => new SafeTool($tool), [
            $this->searchProductsTool,
            $this->getSimilarProductsTool,
            $this->addToCartTool,
            $this->updateCartQuantityTool,
            $this->checkoutTool,
            $this->recallShownProductsTool,
            $this->searchOffersTool,
            $this->listVendorsTool,
            $this->listBrandsTool,
            ...$this->supportTools(),
        ]);
    }

    /** @return array<int, Tool> support tools the admin has switched on */
    private function supportTools(): array
    {
        return array_values(array_filter([
            $this->capabilityService->isEnabled(AssistantCapabilityService::ORDER_TRACKING) ? $this->trackOrderTool : null,
            $this->capabilityService->isEnabled(AssistantCapabilityService::PRODUCT_VERIFICATION) ? $this->verifyProductTool : null,
            $this->capabilityService->isEnabled(AssistantCapabilityService::STORE_HELP) ? $this->storeHelpTool : null,
            $this->capabilityService->isEnabled(AssistantCapabilityService::STYLIST) && app(CompleteTheLookService::class)->isEnabled() ? $this->suggestOutfitTool : null,
        ]));
    }

    private function supportGuidance(): string
    {
        $lines = array_filter([
            $this->capabilityService->isEnabled(AssistantCapabilityService::ORDER_TRACKING)
                ? '- track_order: customer asks where their order is, its status, or when it arrives. Signed-in customers need no details; guests must give the order ID and the phone number used on the order. Report the steps and dates exactly as returned.' : null,
            $this->capabilityService->isEnabled(AssistantCapabilityService::PRODUCT_VERIFICATION)
                ? '- verify_product: customer wants to check if a product is genuine or original. Ask for the serial number (and security code when required) from the authenticity card, then report the result exactly; never call a product fake yourself.' : null,
            $this->capabilityService->isEnabled(AssistantCapabilityService::STORE_HELP)
                ? '- get_store_help: any question about returns, refunds, exchanges, cancellation, shipping, delivery, payment, privacy or terms, and whenever the customer is unhappy, has a complaint or asks for a person. Answer only from the returned policy or FAQ text and share the human support options it returns (support ticket, WhatsApp, phone, email).' : null,
            $this->capabilityService->isEnabled(AssistantCapabilityService::STYLIST) && app(CompleteTheLookService::class)->isEnabled()
                ? '- suggest_outfit: customer asks what goes with an item, how to style it, or wants a complete outfit. Pass that product id and present the returned items as suggestions.' : null,
        ]);

        return $lines === [] ? '' : "SUPPORT TOOLS (use these instead of guessing):\n".implode("\n", $lines)."\n";
    }

    public function systemPrompt(string $language): string
    {
        return (new ShoppingSystemTemplate(offersGuidance: self::OFFERS_GUIDANCE, supportGuidance: $this->supportGuidance()))->build(language: $language);
    }

    public function getActiveProductIds(array $productIds): array
    {
        return $this->productService->getActiveProductIds(productIds: $productIds);
    }
}
