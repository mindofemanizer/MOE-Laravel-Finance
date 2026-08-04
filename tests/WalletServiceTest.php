<?php

use Moe\Core\Exceptions\InsufficientBalance;
use Moe\Finance\Models\Wallet;
use Moe\Finance\Models\WalletTransaction;

it('can create wallet', function () {
    $wallet = Wallet::create([
        'walletable_type' => 'App\\Models\\User',
        'walletable_id' => 1,
        'balance' => 0,
        'currency' => 'IDR',
    ]);

    expect($wallet)->toBeInstanceOf(Wallet::class);
    expect($wallet->balance)->toEqual(0);
});

it('can credit wallet', function () {
    $wallet = Wallet::create([
        'walletable_type' => 'App\\Models\\User',
        'walletable_id' => 1,
        'balance' => 0,
        'currency' => 'IDR',
    ]);

    $transaction = $wallet->credit(50000, 'topup', 'Topup saldo');

    expect($transaction)->toBeInstanceOf(WalletTransaction::class);
    expect($transaction->amount)->toEqual(50000);
    expect($wallet->fresh()->balance)->toEqual(50000);
});

it('can debit wallet', function () {
    $wallet = Wallet::create([
        'walletable_type' => 'App\\Models\\User',
        'walletable_id' => 1,
        'balance' => 100000,
        'currency' => 'IDR',
    ]);

    $transaction = $wallet->debit(30000, 'payment', 'Pembayaran');

    expect($transaction->amount)->toEqual(-30000);
    expect($wallet->fresh()->balance)->toEqual(70000);
});

it('cannot debit insufficient balance', function () {
    $wallet = Wallet::create([
        'walletable_type' => 'App\\Models\\User',
        'walletable_id' => 1,
        'balance' => 10000,
        'currency' => 'IDR',
    ]);

    expect(fn () => $wallet->debit(50000, 'payment', 'Pembayaran'))
        ->toThrow(InsufficientBalance::class);
});

it('has sufficient balance check', function () {
    $wallet = Wallet::create([
        'walletable_type' => 'App\\Models\\User',
        'walletable_id' => 1,
        'balance' => 100000,
        'currency' => 'IDR',
    ]);

    expect($wallet->hasSufficientBalance(50000))->toBeTrue();
    expect($wallet->hasSufficientBalance(150000))->toBeFalse();
});
