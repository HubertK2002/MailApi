<?php

namespace Database\Seeders;

use App\Models\Folder;
use App\Models\User;
use Illuminate\Database\Seeder;

class DefaultFoldersSeeder extends Seeder
{
    /**
     * Tworzy domyślne zakładki admina z config/inbox.php (dawne skrzynki adresów)
     * jako foldery dopasowane po odbiorcy. Uruchamiane raz — pomija, jeśli admin
     * już ma zakładki.
     */
    public function run(): void
    {
        $admin = User::where('type', 'admin')->first();

        if (! $admin) {
            $this->command->warn('Brak admina — pomijam.');

            return;
        }

        if (Folder::where('user_id', $admin->id)->exists()) {
            $this->command->info('Admin ma już zakładki — pomijam.');

            return;
        }

        foreach (config('inbox.mailboxes', []) as $mailbox) {
            Folder::create([
                'user_id' => $admin->id,
                'label' => $mailbox['label'],
                'field' => 'to',
                'pattern' => $mailbox['address'],
                'priority' => 0,
            ]);
        }

        $this->command->info('Utworzono domyślne zakładki admina.');
    }
}
