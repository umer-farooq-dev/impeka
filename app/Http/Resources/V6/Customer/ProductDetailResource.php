<?php

namespace App\Http\Resources\V6\Customer;

use App\Models\Product;
use App\Services\New\LimitedEditionService;
use Illuminate\Http\Request;

class ProductDetailResource extends ProductResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'details' => $this->details,
            'material' => isProductExtraDetailEnabled(field: 'material') ? $this->material : null,
            'care_instructions' => isProductExtraDetailEnabled(field: 'care_instructions') ? $this->care_instructions : null,
            'fit_notes' => isProductExtraDetailEnabled(field: 'fit_notes') ? $this->fit_notes : null,
            'size_guide_image_full_url' => $this->resource instanceof Product ? $this->resource->sizeGuideImageFullUrl() : null,
            'limited_edition' => $this->resource instanceof Product ? $this->limitedEdition($request) : null,
            'colors_formatted' => $this->whenHas('colors_formatted'),
            'average_review' => $this->whenHas('average_review'),
            'digital_product_authors_names' => $this->whenHas('digital_product_authors_names'),
            'digital_product_publishing_house_names' => $this->whenHas('digital_product_publishing_house_names'),
            'restock_requested_list' => $this->whenHas('restock_requested_list'),
            'is_restock_requested' => $this->whenHas('is_restock_requested', fn ($flag) => (int) $flag),
            'digital_variation' => $this->whenLoaded('digitalVariation', fn () => $this->digitalVariation->map(fn ($variation) => [
                'id' => $variation->id,
                'product_id' => $variation->product_id,
                'variant_key' => $variation->variant_key,
                'sku' => $variation->sku,
                'price' => $variation->price,
            ])->values()),
            'reviews' => $this->whenLoaded('reviews', fn () => $this->reviews->map(fn ($review) => [
                'id' => $review->id,
                'product_id' => $review->product_id,
                'customer_id' => $review->customer_id,
                'order_id' => $review->order_id,
                'comment' => $review->comment,
                'rating' => $review->rating,
                'status' => $review->status,
                'attachment_full_url' => $review->attachment_full_url,
                'created_at' => $review->created_at,
                'updated_at' => $review->updated_at,
                'customer' => $review->relationLoaded('customer') && $review->customer !== null ? [
                    'id' => $review->customer->id,
                    'f_name' => $review->customer->f_name,
                    'l_name' => $review->customer->l_name,
                    'image_full_url' => $review->customer->image_full_url,
                ] : null,
            ])->values()),
        ];
    }

    private function limitedEdition(Request $request): ?array
    {
        $service = app(LimitedEditionService::class);

        if (! $service->isLimited($this->resource)) {
            return null;
        }

        $customerId = $request->user()?->id;

        return [
            'launch_at' => $service->launchAt($this->resource)?->toIso8601String(),
            'early_access_tier' => $service->earlyAccessTierName($this->resource),
            'purchase_limit' => (int) $this->resource->getRawOriginal('purchase_limit') ?: null,
            'can_purchase_now' => $service->isPurchasableNow(product: $this->resource, customerId: $customerId),
            'remaining_for_you' => $service->remainingAllowance(product: $this->resource, customerId: $customerId, guestId: null),
        ];
    }
}
