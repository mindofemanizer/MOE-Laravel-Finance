<?php

use Moe\Finance\Contracts\WalletManagerInterface;
use Moe\Finance\Contracts\WalletProviderInterface;
use Moe\Finance\Models\Wallet;
use Moe\Finance\Tests\Stubs\User;

it('resolves the wallet manager contract from the container', function () {
    expect(app(WalletManagerInterface::class))->toBeInstanceOf(WalletManagerInterface::class);
    expect(app(WalletProviderInterface::class))->toBeInstanceOf(WalletProviderInterface::class);
});

it('creates and credits a wallet for a specific owner', function () {
    $owner = new User(['id' => 42]);

    $wallet = app(WalletManagerInterface::class)->walletFor($owner);

    expect($wallet)->toBeInstanceOf(WalletProviderInterface::class);
    expect($wallet->getBalance())->toEqual(0.0);

    $wallet->credit(50000, 'commission_credit', 'Test credit');

    expect($wallet->getBalance())->toEqual(50000.0);
    expect(Wallet::where('walletable_type', User::class)->where('walletable_id', 42)->count())->toBe(1);
});

it('scopes wallets per owner', function () {
    $manager = app(WalletManagerInterface::class);
    $first = new User(['id' => 1]);
    $second = new User(['id' => 2]);

    $manager->walletFor($first)->credit(10000, 'topup');
    $manager->walletFor($second)->credit(25000, 'topup');

    expect($manager->walletFor($first)->getBalance())->toEqual(10000.0);
    expect($manager->walletFor($second)->getBalance())->toEqual(25000.0);
});

it('can debit below zero through the manager for reversals', function () {
    $manager = app(WalletManagerInterface::class);
    $owner = new User(['id' => 7]);

    $wallet = $manager->walletFor($owner);
    $wallet->credit(10000, 'commission_credit');

    $manager->debitAllowNegative($owner, 15000, 'commission_reversal', 'Reversal');

    expect($wallet->getBalance())->toEqual(-5000.0);
});

it('still rejects an overdraft through the regular debit contract', function () {
    $owner = new User(['id' => 8]);
    $wallet = app(WalletManagerInterface::class)->walletFor($owner);
    $wallet->credit(1000, 'topup');

    expect(fn () => $wallet->debit(5000, 'payment'))->toThrow(Exception::class);
    expect($wallet->getBalance())->toEqual(1000.0);
});
