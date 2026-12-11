<?php

namespace App\Http\Controllers;

use App\Models\MemberProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A listed member's profile from the home page alumni list. Contact details are for members only.
 */
class AlumniProfileController extends Controller
{
    public function __invoke(Request $request, MemberProfile $profile): View
    {
        abort_unless(MemberProfile::query()->listedInDirectory()->whereKey($profile->id)->exists(), 404);

        return view('pages.alumni-profile', [
            'profile' => $profile->load(['user', 'user.currentMembership.plan']),
            'viewerIsMember' => (bool) $request->user()?->hasMemberAccess(),
        ]);
    }
}
