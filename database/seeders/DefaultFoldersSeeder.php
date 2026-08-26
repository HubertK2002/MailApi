<?php

namespace Database\Seeders;

use App\Models\Folder;
use App\Models\User;
use Illuminate\Database\Seeder;

class DefaultFoldersSeeder extends Seeder
{
    /**
     * Synchronizuje domyślne zakładki admina. Idempotentne (updateOrCreate po
     * nazwie): tworzy brakujące, poprawia wzorce istniejących, NIE dubluje i NIE
     * rusza innych, własnych zakładek. Można uruchamiać wielokrotnie.
     */
    public function run(): void
    {
        $admin = User::where('type', 'admin')->first();

        if (! $admin) {
            $this->command->warn('Brak admina — pomijam.');

            return;
        }

        // Zakładki po odbiorcy (dawne skrzynki adresów z config/inbox.php).
        foreach (config('inbox.mailboxes', []) as $mailbox) {
            Folder::updateOrCreate(
                ['user_id' => $admin->id, 'label' => $mailbox['label']],
                ['field' => 'to', 'pattern' => $mailbox['address'], 'priority' => 0],
            );
        }

        // Zakładki po nadawcy — portale rekrutacyjne (można edytować/usunąć w UI).
        // Wszystkie priorytet 0: reguła po nadawcy i tak bije regułę po odbiorcy
        // (tie-break), a konkretniejszy wzorzec bije „Inne noreply" (szczegółowość).
        // Wzorzec *no*reply*@... łapie różne formy: noreply@, no-reply@,
        // noreply.career@, account-noreply@ itd.
        $senderFolders = [
            ['label' => 'Pracuj.pl', 'pattern' => '*no*reply*@*pracuj.pl'],
            ['label' => 'Pracuj rekomendacje', 'pattern' => 'rekomendacje@wysylka.pracuj.pl'],
            ['label' => 'JustJoin.it', 'pattern' => '*no*reply*@*justjoin.it'],
            ['label' => 'RocketJobs', 'pattern' => '*no*reply*@*rocketjobs.com'],
            ['label' => 'Śmieci', 'pattern' => 'jobs@hello.justjoin.it'],
            ['label' => 'Inne noreply', 'pattern' => '*no*reply*@*'],
        ];
        foreach ($senderFolders as $sf) {
            Folder::updateOrCreate(
                ['user_id' => $admin->id, 'label' => $sf['label']],
                ['field' => 'from', 'pattern' => $sf['pattern'], 'priority' => 0],
            );
        }

        $this->command->info('Zakładki domyślne zsynchronizowane.');
    }
}
