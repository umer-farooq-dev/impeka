<?php

namespace App\Services\New;

use App\Models\GiftCard;
use App\Services\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gift cards are single-use codes issued by admin. Redeeming one credits the customer's wallet
 * through the same wallet transaction the admin "add fund" uses, so the ledger books it as before.
 */
class GiftCardService extends BaseService
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_REDEEMED = 'redeemed';

    public const STATUS_DISABLED = 'disabled';

    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_REDEEMED, self::STATUS_DISABLED];

    public const MAX_GENERATE_QUANTITY = 200;

    public const RESULT_REDEEMED = 'redeemed';

    public const RESULT_NOT_FOUND = 'not_found';

    public const RESULT_USED = 'already_used';

    public const RESULT_EXPIRED = 'expired';

    public const RESULT_WALLET_OFF = 'wallet_off';

    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const CODE_GROUPS = 4;

    private const CODE_GROUP_LENGTH = 4;

    public function __construct(
        GiftCard $giftCard,
        private readonly CustomerService $customerService,
        private readonly WalletTransactionService $walletTransactionService,
    ) {
        parent::__construct($giftCard);
    }

    public function getList(?string $searchValue = null, ?string $status = null, int|string $dataLimit = DEFAULT_DATA_LIMIT): LengthAwarePaginator
    {
        return $this->query()
            ->with('redeemedBy:id,f_name,l_name,email')
            ->when($searchValue, fn (Builder $builder) => $builder->where(function (Builder $inner) use ($searchValue): void {
                $like = '%'.$this->escapeLikeWildcards($searchValue).'%';
                $inner->where('code', 'like', $like)->orWhere('note', 'like', $like);
            }))
            ->when(in_array($status, self::STATUSES, true), fn (Builder $builder) => $builder->where('status', $status))
            ->orderByDesc('id')
            ->paginate(perPage: (int) $dataLimit)
            ->appends(array_filter(['searchValue' => $searchValue, 'status' => $status]));
    }

    /** @return Collection<int, GiftCard> */
    public function generate(float $amount, int $quantity, ?string $expiresAt, ?string $note, ?int $createdBy): Collection
    {
        $quantity = max(1, min($quantity, self::MAX_GENERATE_QUANTITY));

        return DB::transaction(function () use ($amount, $quantity, $expiresAt, $note, $createdBy): Collection {
            $cards = new Collection;

            for ($i = 0; $i < $quantity; $i++) {
                $cards->push($this->query()->create([
                    'code' => $this->uniqueCode(),
                    'amount' => currencyConverter(amount: $amount),
                    'status' => self::STATUS_ACTIVE,
                    'expires_at' => $expiresAt ?: null,
                    'note' => $note ?: null,
                    'created_by' => $createdBy,
                ]));
            }

            return $cards;
        });
    }

    public function disable(int $id): bool
    {
        return (bool) $this->query()->whereKey($id)->where('status', self::STATUS_ACTIVE)->update(['status' => self::STATUS_DISABLED]);
    }

    /** @return array{result: string, amount?: float} amount is in USD base currency */
    public function redeem(string $code, int $customerId): array
    {
        if ((int) getWebConfig(name: 'wallet_status') !== 1) {
            return ['result' => self::RESULT_WALLET_OFF];
        }

        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));

        return DB::transaction(function () use ($normalized, $customerId): array {
            $card = $this->query()->whereRaw("REPLACE(code, '-', '') = ?", [$normalized])->lockForUpdate()->first();

            if ($card === null || $card->status === self::STATUS_DISABLED) {
                return ['result' => self::RESULT_NOT_FOUND];
            }

            if ($card->status === self::STATUS_REDEEMED) {
                return ['result' => self::RESULT_USED];
            }

            if ($card->expires_at !== null && $card->expires_at->endOfDay()->isPast()) {
                return ['result' => self::RESULT_EXPIRED];
            }

            $customer = $this->customerService->findForWalletUpdate(id: $customerId);

            if ($customer === null) {
                return ['result' => self::RESULT_NOT_FOUND];
            }

            $transaction = $this->walletTransactionService->create(data: [
                'user_id' => $customer->id,
                'transaction_id' => Str::uuid(),
                'reference' => 'gift_card:'.$card->code,
                'transaction_type' => WalletTransactionService::TRANSACTION_TYPE_ADD_FUND_BY_ADMIN,
                'credit' => $card->amount,
                'debit' => 0,
                'balance' => $card->amount + $customer->wallet_balance,
                'payment_method' => null,
            ]);

            if ($transaction === null || ! $this->customerService->incrementWalletBalance(id: $customer->id, amount: $card->amount)) {
                throw new \UnexpectedValueException('Gift card wallet credit was not booked.');
            }

            $card->fill(['status' => self::STATUS_REDEEMED, 'redeemed_by' => $customer->id, 'redeemed_at' => now()])->save();

            return ['result' => self::RESULT_REDEEMED, 'amount' => (float) $card->amount];
        });
    }

    public function resultMessage(array $result): string
    {
        return match ($result['result']) {
            self::RESULT_REDEEMED => translate(':amount was added to your wallet', ['amount' => webCurrencyConverter(amount: $result['amount'] ?? 0)]),
            self::RESULT_USED => translate('This gift card has already been used'),
            self::RESULT_EXPIRED => translate('This gift card has expired'),
            self::RESULT_WALLET_OFF => translate('Gift cards cannot be redeemed right now'),
            default => translate('Gift card code not found'),
        };
    }

    private function uniqueCode(): string
    {
        do {
            $groups = [];
            for ($g = 0; $g < self::CODE_GROUPS; $g++) {
                $group = '';
                for ($c = 0; $c < self::CODE_GROUP_LENGTH; $c++) {
                    $group .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
                }
                $groups[] = $group;
            }
            $code = implode('-', $groups);
        } while ($this->query()->where('code', $code)->exists());

        return $code;
    }
}
