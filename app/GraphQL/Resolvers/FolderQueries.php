<?php

namespace App\GraphQL\Resolvers;

use App\Models\Folder;
use Illuminate\Database\Eloquent\Collection;

class FolderQueries
{
    /**
     * Zakładki zalogowanego konta (najważniejsze u góry).
     */
    public function list(): Collection
    {
        return Folder::where('user_id', auth()->id())
            ->orderByDesc('priority')
            ->orderBy('id')
            ->get();
    }
}
