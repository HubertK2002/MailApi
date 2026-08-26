<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\FolderClassifier;
use Illuminate\Console\Command;

class ReclassifyEmails extends Command
{
    protected $signature = 'folders:reclassify';

    protected $description = 'Przelicza przynależność odebranych maili do zakładek dla wszystkich kont';

    public function handle(FolderClassifier $classifier): int
    {
        $users = User::all();

        foreach ($users as $user) {
            $classifier->reclassifyForUser($user);
        }

        $this->info("Przeliczono zakładki dla {$users->count()} kont.");

        return self::SUCCESS;
    }
}
