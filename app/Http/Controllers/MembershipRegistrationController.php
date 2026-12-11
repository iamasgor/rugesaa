<?php

namespace App\Http\Controllers;

use App\Actions\RegisterMember;
use App\Enums\EventRegistrationStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Services\PayStationGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * The public membership form. New members register and pay without an account; the committee
 * sends their member number and password once it verifies them. A signed status page lets
 * them follow their application and retry a failed payment.
 */
class MembershipRegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'plans' => MembershipPlan::query()->forJoining()->get(),
            'renewalPlans' => MembershipPlan::query()->active()->where('is_renewal', true)->get(),
        ]);
    }

    public function store(Request $request, RegisterMember $registerMember, PayStationGateway $gateway): RedirectResponse
    {
        $user = $registerMember->handle($request->all());

        /** @var Membership $membership */
        $membership = $user->latestMembership()->with('plan')->firstOrFail();

        return $this->sendToGateway($membership, $gateway);
    }

    public function status(Membership $membership): View
    {
        return view('memberships.status', [
            'membership' => $membership->load(['plan', 'user.profile', 'eventRegistrations.event']),
            'payUrl' => URL::signedRoute('memberships.status.pay', $membership),
        ]);
    }

    public function pay(Membership $membership, PayStationGateway $gateway): RedirectResponse
    {
        return $this->sendToGateway($membership->load('plan'), $gateway);
    }

    /**
     * Pay the membership, or the event registration booked alongside it, which covers both fees.
     */
    private function sendToGateway(Membership $membership, PayStationGateway $gateway): RedirectResponse
    {
        $statusUrl = $membership->paymentReturnUrl();

        if (! $membership->needsPayment()) {
            return redirect($statusUrl);
        }

        $payable = $membership->eventRegistrations()
            ->where('status', EventRegistrationStatus::PendingPayment)
            ->with('event')
            ->first() ?? $membership;

        try {
            return redirect()->away($gateway->initiate($payable, $membership->user));
        } catch (PaymentGatewayException) {
            return redirect($statusUrl)->with('error', 'Your registration is saved, but we could not start the payment. Please try again in a few minutes.');
        }
    }
}
