<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class VerifyCashiersCommand extends Command
{
    protected $signature = 'staff:verify-cashiers';

    protected $description = 'Mark any unverified cashier accounts as email-verified';

    public function handle(): int
    {
        $updated = User::query()
            ->where('role', 'cashier')
            ->where('email_verified_at', '=', null)
            ->update(['email_verified_at' => now()]);

        $this->info("Verified {$updated} cashier account(s).");

        return self::SUCCESS;
    }
}
