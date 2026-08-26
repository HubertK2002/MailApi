<?php

namespace App\Services;

use App\Models\Email;
use App\Models\Folder;
use App\Models\User;

class FolderClassifier
{
    /**
     * Id najlepiej dopasowanej zakładki właściciela maila (lub null = „Pozostałe").
     * Wygrywa: najwyższy priorytet → większa szczegółowość wzorca → większe id.
     */
    public function bestFolderId(Email $email): ?int
    {
        $ownerId = $email->user_id ?? $this->adminId();
        if ($ownerId === null) {
            return null;
        }

        $folders = Folder::where('user_id', $ownerId)->get();
        if ($folders->isEmpty()) {
            return null;
        }

        $from = (string) $email->from_address;
        $recipients = $email->to_addresses ?? [];

        $matching = $folders->filter(function (Folder $f) use ($from, $recipients) {
            if ($f->field === 'from') {
                return $f->matchesAddress($from);
            }

            foreach ($recipients as $r) {
                if ($f->matchesAddress((string) $r)) {
                    return true;
                }
            }

            return false;
        });

        if ($matching->isEmpty()) {
            return null;
        }

        // Wygrywa: najwyższy priorytet → reguła po nadawcy przed regułą po odbiorcy
        // → większa szczegółowość wzorca → większe id.
        $rank = fn (Folder $f) => [$f->priority, $f->field === 'from' ? 1 : 0, $f->specificity(), $f->id];
        $best = $matching->sort(fn (Folder $a, Folder $b) => $rank($b) <=> $rank($a))->first();

        return $best->id;
    }

    /**
     * Klasyfikuje pojedynczy odebrany mail.
     */
    public function classify(Email $email): void
    {
        if ($email->direction !== 'inbound') {
            return;
        }

        $email->folder_id = $this->bestFolderId($email);
        $email->save();
    }

    /**
     * Przelicza przynależność do zakładek dla wszystkich odebranych maili danego
     * właściciela (admin = poczta instancji z user_id NULL; demo = swoje).
     */
    public function reclassifyForUser(User $owner): void
    {
        $query = Email::where('direction', 'inbound');

        if ($owner->type === 'admin') {
            $query->whereNull('user_id');
        } else {
            $query->where('user_id', $owner->id);
        }

        $query->chunkById(200, function ($emails) {
            foreach ($emails as $email) {
                $email->folder_id = $this->bestFolderId($email);
                $email->save();
            }
        });
    }

    private function adminId(): ?int
    {
        return User::where('type', 'admin')->value('id');
    }
}
