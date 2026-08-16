<?php

namespace App\Console\Commands;

use App\Models\AccessToken;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateAccessToken extends Command
{
    protected $signature = 'demo:token {--accounts= : Limit kont na token} {--note= : Dla kogo/notatka} {--days= : Ważność w dniach}';

    protected $description = 'Generuje token dostępu (invite) dla instancji demo';

    public function handle(): int
    {
        $plain = Str::random(24);

        $token = AccessToken::create([
            'token' => AccessToken::hashToken($plain),
            'note' => $this->option('note'),
            'max_accounts' => (int) ($this->option('accounts') ?: config('inbox.demo.default_max_accounts')),
            'expires_at' => now()->addDays((int) ($this->option('days') ?: config('inbox.demo.token_ttl_days'))),
        ]);

        $this->newLine();
        $this->info('Token dostępu (pokazany TYLKO teraz — skopiuj go):');
        $this->line("  {$plain}");
        $this->newLine();
        $this->info("Ważny do: {$token->expires_at->toDateTimeString()} | limit kont: {$token->max_accounts}");

        return self::SUCCESS;
    }
}
