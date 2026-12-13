<?php

namespace App\Http\Controllers;

use App\Enums\EventRegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The event (reunion) registration page. Registration is for members only: visitors are
 * asked to log in or become a member first, and active members pay only the event fee.
 */
class EventSignupController extends Controller
{
    public function show(Request $request, Event $event): View|RedirectResponse
    {
        abort_unless($event->isPublished(), 404);

        $user = $request->user();

        if ($user !== null && $this->hasLiveRegistration($event, $user->id)) {
            return to_route('events.show', $event);
        }

        if (! $event->isOpenForRegistration()) {
            return to_route('events.show', $event)->with('error', 'Registration for this event is closed.');
        }

        return view('events.signup', ['event' => $event]);
    }

    /**
     * Logged-out members log in first, then come back to the form.
     */
    public function login(Event $event): RedirectResponse
    {
        return to_route('events.signup', $event);
    }

    private function hasLiveRegistration(Event $event, int $userId): bool
    {
        return EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('user_id', $userId)
            ->whereIn('status', EventRegistrationStatus::holdingSeats())
            ->exists();
    }
}
