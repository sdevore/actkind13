<?php

namespace App\Console\Commands;

use App\Actions\TestAccounts;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;

#[Signature('test-accounts:remove {--force : Delete without asking}')]
#[Description('Delete the manual-test accounts and everything they made')]
class TestAccountsRemove extends Command
{
    public function handle(TestAccounts $testAccounts): int
    {
        $users = $testAccounts->all();

        if ($users->isEmpty()) {
            $this->components->info('There are no test accounts.');

            return self::SUCCESS;
        }

        $this->table(['Name', 'Email'], $users->map(fn (User $user): array => [$user->name, $user->email])->all());

        // Anyone who registered with a test invitation is listed too, so look before agreeing.
        if (! $this->option('force') && ! confirm("Permanently delete these {$users->count()} accounts and everything they made?", default: false)) {
            return self::FAILURE;
        }

        $this->components->info("Removed {$testAccounts->remove()} test accounts.");

        return self::SUCCESS;
    }
}
