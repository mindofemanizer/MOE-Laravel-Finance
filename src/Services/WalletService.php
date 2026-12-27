<?php

declare(strict_types=1);

namespace Moe\Finance\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Moe\Core\Base\BaseService;
use Moe\Finance\Contracts\WalletManagerInterface;
use Moe\Finance\Contracts\WalletProviderInterface;
use Moe\Finance\Models\Wallet;
use Moe\Finance\Models\WalletTransaction;

class WalletService extends BaseService implements WalletManagerInterface, WalletProviderInterface
{
    /**
     * When set, this service instance operates on the wallet of that owner
     * instead of the currently authenticated user.
     */
    protected ?Model $owner = null;

    public function __construct(?Model $owner = null)
    {
        $this->owner = $owner;
    }

    /**
     * Get a wallet provider scoped to the given owner model.
     *
     * @param \Illuminate\Database\Eloquent\Model $owner
     * @return \Moe\Finance\Contracts\WalletProviderInterface
     */
    public function walletFor(Model $owner): WalletProviderInterface
    {
        return new self($owner);
    }

    /**
     * Get or create wallet for the owner (or the authenticated user when unscoped).
     *
     * @return \Moe\Finance\Models\Wallet|null
     */
    public function getWallet(): ?Wallet
    {
        $owner = $this->owner ?? auth()->user();

        if (! $owner) {
            return null;
        }

        return Wallet::firstOrCreate([
            'walletable_type' => $owner->getMorphClass(),
            'walletable_id' => $owner->getKey(),
        ], [
            'balance' => 0,
            'currency' => config('finance.currency', 'IDR'),
        ]);
    }

    /**
     * Get current balance.
     *
     * @return float
     */
    public function getBalance(): float
    {
        $wallet = $this->getWallet();

        return $wallet?->getBalance() ?? 0;
    }

    /**
     * Credit amount to wallet.
     *
     * @param float $amount
     * @param string $type
     * @param string|null $description
     * @return \Moe\Finance\Models\WalletTransaction
     *
     * @throws \RuntimeException
     */
    public function credit(float $amount, string $type, ?string $description = null): WalletTransaction
    {
        $wallet = $this->getWallet();

        if (! $wallet) {
            throw new \RuntimeException('Wallet not found');
        }

        return DB::transaction(function () use ($wallet, $amount, $type, $description) {
            return $wallet->credit($amount, $type, $description);
        });
    }

    /**
     * Debit amount from wallet.
     *
     * @param float $amount
     * @param string $type
     * @param string|null $description
     * @param bool $allowNegative kalau true, saldo boleh minus (mis. reversal komisi yg sudah dicairkan).
     * @return \Moe\Finance\Models\WalletTransaction
     *
     * @throws \RuntimeException
     */
    public function debit(float $amount, string $type, ?string $description = null, bool $allowNegative = false): WalletTransaction
    {
        $wallet = $this->getWallet();

        if (! $wallet) {
            throw new \RuntimeException('Wallet not found');
        }

        return DB::transaction(function () use ($wallet, $amount, $type, $description, $allowNegative) {
            return $wallet->debit($amount, $type, $description, $allowNegative);
        });
    }

    /**
     * Debit the owner's wallet even when the balance is insufficient.
     *
     * @param \Illuminate\Database\Eloquent\Model $owner
     * @param float $amount
     * @param string $type
     * @param string|null $description
     * @return \Moe\Finance\Models\WalletTransaction
     */
    public function debitAllowNegative(Model $owner, float $amount, string $type, ?string $description = null): WalletTransaction
    {
        $wallet = $this->walletFor($owner)->getWallet();

        if (! $wallet instanceof Wallet) {
            throw new \RuntimeException('Wallet not found');
        }

        return DB::transaction(function () use ($wallet, $amount, $type, $description) {
            return $wallet->debit($amount, $type, $description, allowNegative: true);
        });
    }

    /**
     * Check if wallet has sufficient balance.
     *
     * @param float $amount
     * @return bool
     */
    public function hasSufficientBalance(float $amount): bool
    {
        return $this->getBalance() >= $amount;
    }

    /**
     * Transfer between wallets.
     *
     * @param \Moe\Finance\Models\Wallet $from
     * @param \Moe\Finance\Models\Wallet $to
     * @param float $amount
     * @param string|null $description
     *
     * @throws \Moe\Core\Exceptions\InsufficientBalance
     */
    public function transfer(Wallet $from, Wallet $to, float $amount, ?string $description = null): void
    {
        DB::transaction(function () use ($from, $to, $amount, $description) {
            $from->debit($amount, 'transfer_out', $description);
            $to->credit($amount, 'transfer_in', $description);
        });
    }

    /**
     * Get transaction history.
     *
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getTransactions(int $limit = 50): Collection
    {
        $wallet = $this->getWallet();

        if (! $wallet) {
            return new Collection();
        }

        return $wallet->transactions()
            ->latest()
            ->limit($limit)
            ->get();
    }
}
