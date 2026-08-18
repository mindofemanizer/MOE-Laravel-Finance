<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    */
    'currency' => env('FINANCE_CURRENCY', 'IDR'),

    /*
    |--------------------------------------------------------------------------
    | Model Bindings
    |--------------------------------------------------------------------------
    */
    'models' => [

        'wallet' => Moe\Finance\Models\Wallet::class,

        'wallet_transaction' => Moe\Finance\Models\WalletTransaction::class,

        'user' => 'App\\Models\\User',

        'store' => 'App\\Models\\Store',

    ],

    /*
    |--------------------------------------------------------------------------
    | Table Names
    |--------------------------------------------------------------------------
    */
    'tables' => [

        'wallets' => 'finance_wallets',

        'wallet_transactions' => 'finance_wallet_transactions',

    ],

    /*
    |--------------------------------------------------------------------------
    | Wallet Transaction Types
    |--------------------------------------------------------------------------
    */
    /*
    |--------------------------------------------------------------------------
    | Platform Fee
    |--------------------------------------------------------------------------
    */
    'platform_fee' => env('FINANCE_PLATFORM_FEE', 0.02),

    'transaction_types' => [

        'credit' => [
            'topup',
            'refund',
            'commission',
            'transfer_in',
            'adjustment',
        ],

        'debit' => [
            'payment',
            'withdrawal',
            'transfer_out',
            'adjustment',
        ],

    ],

];
