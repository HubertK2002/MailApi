<?php

namespace App\Console\Commands;

use App\Models\AccessToken;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupDemo extends Command
{
    protected $signature = 'demo:cleanup';

    protected $description = 'Kasuje wygasłe konta demo (z mailami i plikami) oraz wygasłe tokeny dostępu';

    public function handle(): int
    {
        $accounts = User::where('type', 'demo')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get();

        $deletedEmails = 0;

        foreach ($accounts as $account) {
            foreach ($account->emails()->with('attachments')->get() as $email) {
                foreach ($email->attachments as $attachment) {
                    if ($attachment->storage_path) {
                        Storage::disk('local')->delete($attachment->storage_path);
                    }
                }
                $email->delete(); // kasuje też wiersze załączników (cascade)
                $deletedEmails++;
            }

            // Usuń katalog załączników konta (jeśli został).
            Storage::disk('local')->deleteDirectory("attachments/{$account->id}");

            $account->tokens()->delete(); // tokeny Sanctum konta
            $account->delete();
        }

        $deletedTokens = AccessToken::where('expires_at', '<', now())->delete();

        $this->info("Skasowano: kont demo={$accounts->count()}, maili={$deletedEmails}, tokenów={$deletedTokens}.");

        return self::SUCCESS;
    }
}
