<?php

declare(strict_types=1);

namespace Moe\Finance\Contracts;

use Illuminate\Database\Eloquent\Model;

interface WalletManagerInterface
{
    /**
     * Get a wallet provider scoped to the given owner model.
     *
     * The wallet is created on first use if it does not exist yet.
     *
     * @param \Illuminate\Database\Eloquent\Model $owner
     * @return \Moe\Finance\Contracts\WalletProviderInterface
     */
    public function walletFor(Model $owner): WalletProviderInterface;

    /**
     * Debit the owner's wallet even when the balance is insufficient.
     *
     * Used for reversals of money that has already been withdrawn
     * (e.g. a released commission), where the wallet may go negative.
     *
     * @param \Illuminate\Database\Eloquent\Model $owner
     * @param float $amount
     * @param string $type
     * @param string|null $description
     * @return \Illuminate\Database\Eloquent\Model
     */
    public function debitAllowNegative(Model $owner, float $amount, string $type, ?string $description = null): Model;
}
