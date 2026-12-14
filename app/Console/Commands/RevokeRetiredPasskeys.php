<?php

namespace App\Console\Commands;

use App\Models\LedgerCredential;
use App\Support\PasskeyConfig;
use Illuminate\Console\Command;

class RevokeRetiredPasskeys extends Command
{
    protected $signature = 'ledger:revoke-retired-passkeys {handle}';

    protected $description = 'Remove passkeys belonging to a retired Ledger operator';

    public function handle(): int
    {
        $handle = (string) $this->argument('handle');
        if (trim($handle) === '' || $handle === PasskeyConfig::resolve()['user_handle']) {
            $this->error('現在の利用者とは異なる、以前のユーザーハンドルを指定してください。');

            return self::FAILURE;
        }

        $credentials = LedgerCredential::query()->where('user_handle', $handle);
        $ids = $credentials->get(['id', 'user_handle'])->whereStrict('user_handle', $handle)->modelKeys();
        if ($ids === []) {
            $this->info('該当するパスキーはありません。');

            return self::SUCCESS;
        }

        if (! $this->confirm('指定した以前の利用者のパスキーを '.count($ids).' 件削除しますか？')) {
            return self::FAILURE;
        }

        $deleted = $credentials->whereKey($ids)->delete();
        $this->info("パスキーを {$deleted} 件削除しました。");

        return self::SUCCESS;
    }
}
