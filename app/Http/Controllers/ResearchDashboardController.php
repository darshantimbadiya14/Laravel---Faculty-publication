<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ResearchDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $byApproval = Publication::visibleTo($user)
            ->selectRaw('approval_status, COUNT(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        return view('dashboard.publications', [
            'stats' => [
                'total' => $byApproval->sum(),
                'approved' => $byApproval['approved'] ?? 0,
                'pending' => $byApproval['pending'] ?? 0,
                'thisYear' => Publication::visibleTo($user)->whereYear('publication_date', now()->year)->count(),
                'citations' => (int) Publication::visibleTo($user)->sum('citations'),
                'faculty' => Faculty::count(),
            ],
            'charts' => collect([
                'year' => $this->countBy($user, Publication::yearSql())->sortKeys()->take(-10),
                'type' => $this->countBy($user, 'publication_type')->sortDesc(),
                'indexing' => $this->countBy($user, 'indexing')->sortDesc(),
                'department' => Publication::visibleTo($user)
                    ->join('faculties', 'faculties.id', '=', 'publications.faculty_id')
                    ->selectRaw('faculties.department as label, COUNT(*) as total')
                    ->groupBy('faculties.department')
                    ->pluck('total', 'label')
                    ->sortDesc(),
            ]),
            'topFaculty' => Faculty::withCount(['publications' => fn ($q) => $q->where('approval_status', 'approved')])
                ->withSum(['publications' => fn ($q) => $q->where('approval_status', 'approved')], 'citations')
                ->orderByDesc('publications_count')
                ->orderBy('name')
                ->limit(5)
                ->get(),
            'pending' => Publication::with('faculty')
                ->visibleTo($user)
                ->where('approval_status', 'pending')
                ->oldest('updated_at')
                ->limit(5)
                ->get(),
            'recent' => Publication::with('faculty')->visibleTo($user)->latest('id')->limit(5)->get(),
        ]);
    }

    /** @param  literal-string  $expression  a column or SQL expression, never user input */
    private function countBy(User $user, string $expression): Collection
    {
        return Publication::visibleTo($user)
            ->selectRaw("{$expression} as label, COUNT(*) as total")
            ->groupBy('label')
            ->pluck('total', 'label');
    }
}
