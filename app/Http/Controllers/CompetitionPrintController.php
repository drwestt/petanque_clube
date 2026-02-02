<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CompetitionPrintController extends Controller
{
    public function printPartie(Request $request, Competition $competition, int $partie)
    {
        // Verify ownership
        if ($competition->user_id !== auth()->id()) {
            abort(403);
        }

        $matches = $competition->matches()
            ->where('round', $partie)
            ->with(['team1', 'team2', 'terrainModel'])
            ->orderBy('poule_number')
            ->orderBy('match_number')
            ->get();

        $pdf = Pdf::loadView('pdf.competition-partie', [
            'competition' => $competition,
            'partie' => $partie,
            'matches' => $matches,
        ]);

        $pdf->setPaper('A4', 'landscape');

        return $pdf->stream("partie-{$partie}-{$competition->name}.pdf");
    }

    public function printPoule(Request $request, Competition $competition, int $poule)
    {
        // Verify ownership
        if ($competition->user_id !== auth()->id()) {
            abort(403);
        }

        $matches = $competition->matches()
            ->where('poule_number', $poule)
            ->with(['team1', 'team2', 'terrainModel'])
            ->orderBy('round')
            ->orderBy('match_number')
            ->get();

        $teams = $competition->teams()
            ->where('poule_number', $poule)
            ->orderByDesc('wins')
            ->orderByRaw('points_for - points_against DESC')
            ->get();

        $pdf = Pdf::loadView('pdf.competition-poule', [
            'competition' => $competition,
            'poule' => $poule,
            'matches' => $matches,
            'teams' => $teams,
        ]);

        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream("poule-{$poule}-{$competition->name}.pdf");
    }
}
