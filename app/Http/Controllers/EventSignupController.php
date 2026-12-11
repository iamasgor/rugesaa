<?php

namespace App\Http\Controllers;

use App\Actions\RegisterMember;
use App\Enums\EventRegistrationStatus;
use App\Exceptions\EventRegistrationException;
use App\Exceptions\PaymentGatewayException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\MembershipPlan;
use App\Services\EventRegistrar;
use App\Services\PayStationGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * One form for event (reunion) registration: new members join and register in a single
 * payment, existing members log in and pay only the event fee.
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

        $plans = MembershipPlan::query()->forJoining()->get();

        return view('events.signup', [
            'event' => $event,
            'plans' => $plans,
            'pendingMembership' => $user?->hasMemberAccess() ? null : $user?->pendingMembership()?->load('plan'),
        ]);
    }

    /**
     * Existing members choose "existing" while logged out: log in, then come back to the form.
     */
    public function login(Event $event): RedirectResponse
    {
        return to_route('events.signup', $event);
    }

    /**
     * Register the new member and their membership, book them on the event and send them to
     * the gateway for both fees in one payment. They log in later with the member ID and
     * password the committee sends on verification.
     */
    public function store(Request $request, Event $event, RegisterMember $registerMember, EventRegistrar $registrar, PayStationGateway $gateway): RedirectResponse
    {
        abort_unless($event->isPublished(), 404);

        if (! $event->isOpenForRegistration()) {
            return to_route('events.show', $event)->with('error', 'Registration for this event is closed.');
        }

        $guests = Validator::make($request->only('guests'), [
            'guests' => ['nullable', 'integer', 'min:0', 'max:'.$event->max_guests],
        ])->validate()['guests'] ?? 0;

        if ($event->capacity !== null && $event->seatsTaken() + 1 + (int) $guests > $event->capacity) {
            return back()->withInput()->with('error', 'Sorry, there are not enough seats left for your booking.');
        }

        $user = $registerMember->handle($request->all());

        try {
            $registration = $registrar->register($event, $user, (int) $guests);
        } catch (EventRegistrationException $exception) {
            return redirect($user->latestMembership()->firstOrFail()->paymentReturnUrl())
                ->with('error', 'Your membership registration is saved, but: '.$exception->getMessage());
        }

        $registration->load('event', 'membership.plan');

        if (! $registration->needsPayment()) {
            return redirect($registration->paymentReturnUrl())->with('status', 'You are registered. Your seat will be confirmed once the committee verifies your membership.');
        }

        try {
            return redirect()->away($gateway->initiate($registration, $user));
        } catch (PaymentGatewayException) {
            return redirect($registration->paymentReturnUrl())
                ->with('error', 'Your registration is saved and your seat is held, but we could not start the payment. Please try again in a few minutes.');
        }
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
