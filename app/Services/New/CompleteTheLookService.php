<?php

namespace App\Services\New;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

/**
 * "Complete the look": popular items from other categories in a similar price band,
 * used on the product page, in the API and by the AI stylist tool.
 */
class CompleteTheLookService
{
    public const SETTING_KEY = 'complete_the_look_status';

    private const PRICE_BAND_LOW = 0.4;

    private const PRICE_BAND_HIGH = 2.5;

    public function isEnabled(): bool
    {
        return (bool) getWebConfig(name: self::SETTING_KEY);
    }

    /** @return Collection<int, Product> */
    public function forProduct(Product $product, int $limit = 4): Collection
    {
        $price = (float) $product->unit_price;
        $baseQuery = fn () => Product::query()
            ->active()
            ->where('id', '!=', $product->id)
            ->where('category_id', '!=', $product->category_id);

        $matches = $baseQuery()
            ->when($price > 0, fn ($query) => $query->whereBetween('unit_price', [$price * self::PRICE_BAND_LOW, $price * self::PRICE_BAND_HIGH]))
            ->orderByDesc('order_count')
            ->limit($limit)
            ->get();

        if ($matches->count() >= $limit) {
            return $matches;
        }

        return $matches->concat(
            $baseQuery()->whereNotIn('id', $matches->pluck('id'))->orderByDesc('order_count')->limit($limit - $matches->count())->get()
        );
    }
}
