<?php

namespace App\GraphQL\Resolvers;

use App\Models\Folder;
use App\Services\FolderClassifier;

class FolderMutations
{
    public function __construct(private readonly FolderClassifier $classifier) {}

    public function create(mixed $root, array $args): Folder
    {
        $user = auth()->user();

        $folder = Folder::create([
            'user_id' => $user->id,
            'label' => $args['label'],
            'field' => $this->normalizeField($args['field']),
            'pattern' => trim($args['pattern']),
            'priority' => $args['priority'] ?? 0,
        ]);

        $this->classifier->reclassifyForUser($user);

        return $folder;
    }

    public function update(mixed $root, array $args): ?Folder
    {
        $user = auth()->user();

        $folder = Folder::where('user_id', $user->id)->find($args['id']);
        if (! $folder) {
            return null;
        }

        if (isset($args['label'])) {
            $folder->label = $args['label'];
        }
        if (isset($args['field'])) {
            $folder->field = $this->normalizeField($args['field']);
        }
        if (isset($args['pattern'])) {
            $folder->pattern = trim($args['pattern']);
        }
        if (array_key_exists('priority', $args) && $args['priority'] !== null) {
            $folder->priority = $args['priority'];
        }
        $folder->save();

        $this->classifier->reclassifyForUser($user);

        return $folder;
    }

    public function delete(mixed $root, array $args): bool
    {
        $user = auth()->user();

        $folder = Folder::where('user_id', $user->id)->find($args['id']);
        if (! $folder) {
            return false;
        }

        $folder->delete(); // emails.folder_id -> NULL (nullOnDelete)
        // Maile z usuniętej zakładki mogą teraz pasować do innej — przelicz.
        $this->classifier->reclassifyForUser($user);

        return true;
    }

    private function normalizeField(string $field): string
    {
        return in_array($field, ['from', 'to'], true) ? $field : 'from';
    }
}
