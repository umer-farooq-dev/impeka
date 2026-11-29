<?php

namespace Modules\AI\app\Tools;

use App\Models\BusinessPage;
use App\Models\HelpTopic;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class StoreHelpTool implements Tool
{
    private const POLICY_EXCERPT_LENGTH = 1200;

    private const FAQ_LIMIT = 5;

    /** Topic words the customer may use, mapped to the store page that answers them. */
    private const TOPIC_PAGES = [
        'return' => 'return-policy',
        'refund' => 'refund-policy',
        'cancel' => 'cancellation-policy',
        'shipping' => 'shipping-policy',
        'delivery' => 'shipping-policy',
        'privacy' => 'privacy-policy',
        'terms' => 'terms-and-conditions',
        'about' => 'about-us',
    ];

    public function name(): string
    {
        return 'get_store_help';
    }

    public function description(): string
    {
        return 'Get the store\'s own policies and FAQ answers (returns, refunds, exchanges, cancellation, shipping and delivery, privacy, terms, payment) '
            .'and the ways to reach a human (support ticket, WhatsApp, phone, email). '
            .'Call this before answering any policy or support question, and whenever the customer wants to complain, is unhappy, '
            .'or asks for a person. Answer only from what it returns; if it has no answer, offer the human support options.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'topic' => $schema->string()->description('Short topic in English, e.g. "return", "refund", "shipping", "exchange", "payment", "contact".')->required(),
        ];
    }

    public function handle(Request $request): string
    {
        $topic = strtolower(trim((string) $request->string('topic')));

        return json_encode([
            'policies' => $this->policiesFor(topic: $topic),
            'faq' => $this->faqFor(topic: $topic),
            'human_support' => $this->humanSupport(),
        ]);
    }

    private function policiesFor(string $topic): array
    {
        $slugs = collect(self::TOPIC_PAGES)
            ->filter(fn (string $slug, string $word): bool => $topic !== '' && str_contains($topic, $word))
            ->values()
            ->unique()
            ->all();

        if ($slugs === []) {
            return [];
        }

        return BusinessPage::query()
            ->where('status', 1)
            ->whereIn('slug', $slugs)
            ->get()
            ->map(fn (BusinessPage $page): array => [
                'title' => $page->title,
                'url' => route('business-page.view', ['slug' => $page->slug]),
                'text' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $page->description))), self::POLICY_EXCERPT_LENGTH),
            ])
            ->all();
    }

    private function faqFor(string $topic): array
    {
        $words = array_values(array_filter(preg_split('/\s+/', $topic) ?: [], fn (string $word): bool => mb_strlen($word) >= 3));

        return HelpTopic::query()
            ->status()
            ->where('type', 'default')
            ->when($words !== [], fn ($query) => $query->where(function ($inner) use ($words): void {
                foreach ($words as $word) {
                    $inner->orWhere('question', 'like', '%'.addcslashes($word, '%_\\').'%')
                        ->orWhere('answer', 'like', '%'.addcslashes($word, '%_\\').'%');
                }
            }))
            ->orderBy('ranking')
            ->limit(self::FAQ_LIMIT)
            ->get(['question', 'answer'])
            ->map(fn (HelpTopic $faq): array => ['question' => $faq->question, 'answer' => Str::limit(strip_tags((string) $faq->answer), 500)])
            ->all();
    }

    private function humanSupport(): array
    {
        $whatsapp = getWebConfig(name: 'whatsapp');

        return array_filter([
            'support_ticket_url' => route('account-tickets'),
            'contact_page_url' => route('contacts'),
            'whatsapp' => is_array($whatsapp) && ! empty($whatsapp['status']) && ! empty($whatsapp['phone']) ? $whatsapp['phone'] : null,
            'phone' => getWebConfig(name: 'company_phone') ?: null,
            'email' => getWebConfig(name: 'company_email') ?: null,
        ]);
    }
}
