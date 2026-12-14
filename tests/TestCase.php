<?php

namespace Tests;

use App\Support\PasskeyConfig;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function withLedgerSession(): static
    {
        return $this->withSession([
            'ledger_authenticated' => true,
            'ledger_user_handle' => PasskeyConfig::resolve()['user_handle'],
        ]);
    }
}
