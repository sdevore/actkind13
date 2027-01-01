<?php

namespace App\Console\Commands;

use App\Actions\TestAccounts;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('test-accounts:create
    {--email= : Base address for the ordinary test accounts}
    {--blocked-email= : Base address, on a different mailbox, for the accounts to be suspended or closed}
    {--password= : Password for every test account (prompted for when left out, which keeps it out of shell history)}
    {--force : Run in production without asking}')]
#[Description('Create or reset the accounts used for manual testing')]
class TestAccountsCreate extends Command
{
    use ConfirmableTrait;

    public function handle(TestAccounts $testAccounts): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $input = [
            'email' => $this->option('email') ?? text('Base email for test accounts', required: true),
            'blocked-email' => $this->option('blocked-email') ?? text('Base email for blocked test accounts', required: true),
            'password' => $this->option('password') ?? password('Password for every test account', required: true),
        ];

        $validator = Validator::make($input, [
            'email' => ['required', 'email'],
            'blocked-email' => ['required', 'email'],
            'password' => ['required', Password::default()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        try {
            $result = $testAccounts->create($input['email'], $input['blocked-email'], $input['password']);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(['Account', 'Role', 'Email'], $result['accounts']);
        $this->components->twoColumnDetail('Unused invitation code', $result['code']);
        $this->components->twoColumnDetail('Two-factor secret (twofactor)', $result['secret']);
        $this->components->twoColumnDetail('Recovery codes', implode(' ', $result['recoveryCodes']));

        return self::SUCCESS;
    }
}
