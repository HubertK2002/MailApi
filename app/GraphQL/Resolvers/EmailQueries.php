<?php

namespace App\GraphQL\Resolvers;

use App\Models\Email;

class EmailQueries
{
    /**
     * Pojedynczy mail z uwzględnieniem widoczności: konto demo widzi tylko swoje,
     * admin — dowolny (potrzebne do panelu podglądu kont demo).
     */
    public function single(mixed $root, array $args): ?Email
    {
        $user = auth()->user();

        if ($user && $user->isDemo()) {
            return Email::where('user_id', $user->id)->find($args['id']);
        }

        return Email::find($args['id']);
    }
}
