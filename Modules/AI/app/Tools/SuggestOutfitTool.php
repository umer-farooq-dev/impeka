<?php

namespace Modules\AI\app\Tools;

use App\Models\Product;
use App\Services\New\ColorService;
use App\Services\New\CompleteTheLookService;
use App\Services\New\ProductRetailService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Modules\AI\app\Services\ShoppingAssistant\ProductCollector;
use Modules\AI\app\Traits\ProductCardBuilderTrait;

class SuggestOutfitTool implements Tool
{
    use ProductCardBuilderTrait;

    private const LIMIT = 4;

    public function __construct(
        private readonly CompleteTheLookService $completeTheLookService,
        private readonly ProductRetailService $productService,
        private readonly ColorService $colorService,
        private readonly ProductCollector $collector,
    ) {}

    public function name(): string
    {
        return 'suggest_outfit';
    }

    public function description(): string
    {
        return 'Virtual stylist: suggest items from OTHER categories that complete the look with a specific product (e.g. a bag or shoes for a dress). '
            .'Use when the customer asks what goes with an item, how to style it, or for a complete outfit. Pass the product id from INTERNAL CONTEXT.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'product_id' => $schema->integer()->description('ID of the product to style around.')->required(),
        ];
    }

    public function handle(Request $request): string
    {
        $product = Product::query()->active()->find((int) $request->integer('product_id'));

        if ($product === null) {
            return json_encode(['status' => 'not_found', 'message' => 'That product is not available. Ask which item they want to style.']);
        }

        $cards = $this->buildCards($this->completeTheLookService->forProduct(product: $product, limit: self::LIMIT)->all());
        $this->collector->add(products: $cards, toolName: $this->name());

        return json_encode(['status' => $cards === [] ? 'none' : 'found', 'for_product' => $product->name, 'total' => count($cards), 'products' => $cards]);
    }
}
