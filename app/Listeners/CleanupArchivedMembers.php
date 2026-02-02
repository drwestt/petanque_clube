<?php

namespace App\Listeners;

use App\Models\Member;
use Illuminate\Auth\Events\Login;

class CleanupArchivedMembers
{
    /**
     * Handle the event.
     *
     * Supprime automatiquement les membres archivés depuis plus d'un an
     * lors de la connexion du club.
     */
    public function handle(Login $event): void
    {
        $user = $event->user;

        // Supprimer les membres archivés depuis plus d'un an pour ce club
        Member::where('user_id', $user->id)
            ->archived()
            ->where('archived_at', '<', now()->subYear())
            ->delete();
    }
}
