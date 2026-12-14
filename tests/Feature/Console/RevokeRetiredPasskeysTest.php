<?php

namespace Tests\Feature\Console;

use App\Models\LedgerCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Tests\TestCase;

#[RequiresPhpExtension('pdo_sqlite')]
class RevokeRetiredPasskeysTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_confirmed_retired_passkeys_can_be_removed(): void
    {
        config(['services.ledger_passkey.user_handle' => 'current-user']);
        $current = LedgerCredential::factory()->create(['user_handle' => 'current-user']);
        LedgerCredential::factory()->count(2)->create(['user_handle' => 'retired-user']);
        $other = LedgerCredential::factory()->create(['user_handle' => 'other-user']);

        $this->artisan('ledger:revoke-retired-passkeys current-user')->assertFailed();
        $this->artisan('ledger:revoke-retired-passkeys retired-user')
            ->expectsConfirmation('指定した以前の利用者のパスキーを 2 件削除しますか？', 'no')
            ->assertFailed();
        $this->assertDatabaseCount('ledger_credentials', 4);

        $this->artisan('ledger:revoke-retired-passkeys retired-user')
            ->expectsConfirmation('指定した以前の利用者のパスキーを 2 件削除しますか？', 'yes')
            ->assertSuccessful();
        $this->assertDatabaseCount('ledger_credentials', 2);
        $this->assertModelExists($current);
        $this->assertModelExists($other);
        $this->artisan('ledger:revoke-retired-passkeys retired-user')->assertSuccessful();
    }
}
