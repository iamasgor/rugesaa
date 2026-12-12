<?php

namespace App\Http\Controllers;

use App\Models\BatchRepresentative;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The public list of batch representatives, searchable by mobile number and passing year.
 */
class BatchRepresentativeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $years = BatchRepresentative::query()
            ->distinct()
            ->orderByDesc('passing_year')
            ->pluck('passing_year');

        $year = $years->contains($request->integer('year')) ? $request->integer('year') : null;
        $phone = trim((string) $request->query('phone'));

        $representatives = BatchRepresentative::query()
            ->when($year, fn ($query, int $year) => $query->where('passing_year', $year))
            ->when($phone !== '', fn ($query) => $query->wherePhoneMatches($phone))
            ->ordered()
            ->paginate(50)
            ->withQueryString()
            ->fragment('search');

        return view('pages.representatives', [
            'representatives' => $representatives,
            'years' => $years,
            'selectedYear' => $year,
            'phone' => $phone,
        ]);
    }
}
