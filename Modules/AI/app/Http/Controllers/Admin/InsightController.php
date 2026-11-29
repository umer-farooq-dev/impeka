<?php

namespace Modules\AI\app\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Modules\AI\app\Services\New\BusinessInsightService;
use Throwable;

class InsightController extends Controller
{
    private const DRAFT_TONES = ['elegant', 'warm', 'playful', 'minimal'];

    public function __construct(private readonly BusinessInsightService $insightService) {}

    public function index(): View
    {
        return view('ai::admin-views.ai-insights', [
            'summary' => $this->insightService->getBusinessSummary(),
            'inventory' => $this->insightService->getInventoryInsights(),
            'assistantUsage' => $this->insightService->getAssistantUsage(),
            'aiAvailable' => $this->insightService->isAiAvailable(),
            'products' => Product::query()->withoutGlobalScopes()->where('status', 1)->orderBy('name')->pluck('name', 'id')->all(),
            'channels' => BusinessInsightService::MARKETING_CHANNELS,
            'tones' => self::DRAFT_TONES,
            'languages' => getContentLanguages(),
            'periodDays' => BusinessInsightService::PERIOD_DAYS,
        ]);
    }

    public function writeSummary(Request $request): RedirectResponse
    {
        $request->validate(['language' => ['nullable', 'string', Rule::in(getContentLanguages())]]);

        return $this->withAiResult(key: 'ai_summary', callback: fn (): string => $this->insightService->writeSummary(
            summary: $this->insightService->getBusinessSummary(),
            inventory: $this->insightService->getInventoryInsights()->all(),
            language: getLanguageName($request['language'] ?? getSystemDefaultLanguage()),
        ));
    }

    public function draftMarketing(Request $request): RedirectResponse
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'channel' => ['required', Rule::in(BusinessInsightService::MARKETING_CHANNELS)],
            'tone' => ['required', Rule::in(self::DRAFT_TONES)],
            'language' => ['nullable', 'string', Rule::in(getContentLanguages())],
        ]);

        $product = Product::query()->find($request['product_id']);

        return $this->withAiResult(key: 'ai_marketing_draft', callback: fn (): string => $this->insightService->draftMarketing(
            product: $product,
            channel: $request['channel'],
            tone: $request['tone'],
            language: getLanguageName($request['language'] ?? getSystemDefaultLanguage()),
        ));
    }

    private function withAiResult(string $key, callable $callback): RedirectResponse
    {
        if (! $this->insightService->isAiAvailable()) {
            ToastMagic::error(translate('Set up an AI provider first under 3rd Party > AI Setting'));

            return back();
        }

        try {
            return back()->with($key, trim($callback()))->withInput();
        } catch (Throwable $exception) {
            Log::warning('AI insight generation failed', ['error' => $exception->getMessage()]);
            ToastMagic::error(translate('The AI could not answer right now. Please try again.'));

            return back()->withInput();
        }
    }
}
