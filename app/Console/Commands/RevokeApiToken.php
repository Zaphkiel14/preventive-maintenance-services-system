<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('pmss:revoke-api-token {name : The name the token was issued under, e.g. ims}')]
#[Description('Delete every API token of an integration\'s service user')]
class RevokeApiToken extends Command
{
    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));
        $user = User::query()->where('email', User::serviceEmail(Str::slug($name)))->first();

        if ($user === null) {
            $this->components->error("There is no service user for \"{$name}\".");

            return self::FAILURE;
        }

        $count = (int) $user->tokens()->delete();

        $this->components->info("Revoked {$count} token(s) for \"{$name}\".");

        return self::SUCCESS;
    }
}
