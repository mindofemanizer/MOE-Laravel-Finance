# Changelog

All notable changes to this package will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-08-11

### Added
- `Wallet` model with balance tracking (`finance_wallets` table)
- `WalletTransaction` model for full transaction history (`finance_wallet_transactions` table)
- `WalletService` with credit, debit, transfer, balance check, and transaction history methods
- `WalletProviderInterface` contract for wallet operations
- `RefundableInterface` contract for refundable models
- `CreditMerchantOnOrderCompleted` event listener
- `FinanceServiceProvider` with config and migration publishing
- Configurable currency and table names via `config/finance.php`
