<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class MemberExportController extends Controller
{
    public function exportPdf(Request $request)
    {
        $query = Member::where('user_id', auth()->id());

        // Apply filters from request
        if ($request->filled('sport')) {
            $query->where('sport', $request->sport);
        }

        if ($request->filled('is_licensed')) {
            $query->where('is_licensed', $request->is_licensed === 'true' || $request->is_licensed === '1');
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active === 'true' || $request->is_active === '1');
        }

        if ($request->filled('level')) {
            $query->where('level', $request->level);
        }

        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }

        $members = $query->orderBy('last_name')->orderBy('first_name')->get();

        // Parse columns to display
        $defaultColumns = ['name', 'phone', 'sport', 'level', 'licensed', 'license_number', 'rating', 'active'];
        $columns = $request->filled('columns')
            ? explode(',', $request->columns)
            : $defaultColumns;

        $pdf = Pdf::loadView('pdf.members', [
            'members' => $members,
            'columns' => $columns,
            'filters' => [
                'sport' => $request->sport,
                'is_licensed' => $request->is_licensed,
                'is_active' => $request->is_active,
                'level' => $request->level,
                'gender' => $request->gender,
            ],
            'user' => auth()->user(),
        ]);

        // Use landscape if many columns
        $orientation = count($columns) > 6 ? 'landscape' : 'portrait';
        $pdf->setPaper('A4', $orientation);

        return $pdf->download('membres_'.date('Y-m-d').'.pdf');
    }
}
