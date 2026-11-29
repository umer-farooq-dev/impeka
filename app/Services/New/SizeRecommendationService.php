<?php

namespace App\Services\New;

use App\Models\Category;
use App\Models\Product;

/**
 * Suggests a size from the customer's body measurements and the category's size chart (cm).
 * The answer is guidance only; it never promises a fit.
 */
class SizeRecommendationService
{
    public const SETTING_KEY = 'size_recommendation_status';

    public const MEASUREMENTS = ['bust', 'waist', 'hips'];

    public const MAX_ROWS = 8;

    public function isEnabled(): bool
    {
        return (bool) getWebConfig(name: self::SETTING_KEY);
    }

    /** Clean chart rows from the category form. */
    public function normalizeChart(mixed $rows): ?array
    {
        $chart = collect(is_array($rows) ? $rows : [])
            ->filter(fn ($row): bool => is_array($row) && filled($row['size'] ?? null))
            ->take(self::MAX_ROWS)
            ->map(function (array $row): array {
                $clean = ['size' => mb_substr(trim((string) $row['size']), 0, 20)];
                foreach (self::MEASUREMENTS as $measurement) {
                    foreach (['min', 'max'] as $bound) {
                        $value = $row[$measurement.'_'.$bound] ?? null;
                        $clean[$measurement.'_'.$bound] = is_numeric($value) && $value > 0 ? round((float) $value, 1) : null;
                    }
                }

                return $clean;
            })
            ->values()
            ->all();

        return $chart === [] ? null : $chart;
    }

    /** The chart of the product's most specific category that has one. */
    public function chartForProduct(Product $product): ?array
    {
        $categoryIds = array_values(array_filter([$product->sub_sub_category_id, $product->sub_category_id, $product->category_id]));

        if ($categoryIds === []) {
            return null;
        }

        $categories = Category::query()->withoutGlobalScopes()->whereIn('id', $categoryIds)->whereNotNull('size_chart')->get(['id', 'size_chart'])->keyBy('id');

        foreach ($categoryIds as $categoryId) {
            $chart = $categories->get($categoryId)?->size_chart;
            if (is_array($chart) && $chart !== []) {
                return $chart;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $measurements  bust/waist/hips in cm (any subset)
     * @return array{size: string, exact: bool, notes: array<int, string>}|null
     */
    public function recommend(array $chart, array $measurements): ?array
    {
        $given = collect(self::MEASUREMENTS)
            ->mapWithKeys(fn (string $key): array => [$key => is_numeric($measurements[$key] ?? null) ? (float) $measurements[$key] : null])
            ->filter(fn (?float $value): bool => $value !== null && $value > 0)
            ->all();

        if ($given === [] || $chart === []) {
            return null;
        }

        $best = null;

        foreach ($chart as $row) {
            $distance = 0.0;
            $notes = [];

            foreach ($given as $key => $value) {
                $min = $row[$key.'_min'] ?? null;
                $max = $row[$key.'_max'] ?? null;

                if ($min !== null && $value < $min) {
                    $distance += $min - $value;
                    $notes[] = translate(':measurement is below this size range', ['measurement' => translate(ucfirst($key))]);
                } elseif ($max !== null && $value > $max) {
                    $distance += $value - $max;
                    $notes[] = translate(':measurement is above this size range', ['measurement' => translate(ucfirst($key))]);
                }
            }

            if ($best === null || $distance < $best['distance']) {
                $best = ['size' => $row['size'], 'distance' => $distance, 'notes' => $notes];
            }
        }

        return ['size' => $best['size'], 'exact' => $best['distance'] == 0.0, 'notes' => $best['notes']];
    }
}
