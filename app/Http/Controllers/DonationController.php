<?php

namespace App\Http\Controllers;

use App\Actions\RegisterMember;
use App\Enums\DonationPaymentMethod;
use App\Enums\DonationStatus;
use App\Enums\SitePage;
use App\Exceptions\PaymentGatewayException;
use App\Http\Requests\StoreDonationRequest;
use App\Models\Donation;
use App\Models\DonationCampaign;
use App\Services\PayStationGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class DonationController extends Controller
{
    public function __construct(private readonly PayStationGateway $gateway) {}

    public function show(Request $request): View
    {
        $user = $request->user()?->loadMissing('profile');
        $profile = $user?->profile;

        return view('pages.donate', [
            'content' => SitePage::Donate->content(),
            'campaigns' => DonationCampaign::query()->open()->pluck('name', 'id')->all(),
            'degrees' => StoreDonationRequest::degreeOptions(),
            'passingYears' => RegisterMember::passingYears(),
            'paymentMethods' => DonationPaymentMethod::cases(),
            'donor' => [
                'name' => $user->name ?? '',
                'email' => $user->email ?? '',
                'phone' => $profile->phone ?? '',
                'degree' => $profile?->degree->value,
                'passing_year' => preg_match('/^\d{4}/', (string) $profile?->batch, $matches) === 1 ? $matches[0] : null,
            ],
        ]);
    }

    /**
     * Online donations go to PayStation; bank payments are saved for an admin to verify.
     */
    public function store(StoreDonationRequest $request): RedirectResponse
    {
        $method = $request->paymentMethod();
        $slip = $request->file('payment_slip');

        $donation = new Donation([
            ...$request->safe()->except(['payment_slip']),
            'email' => $request->filled('email') ? $request->string('email')->lower()->toString() : null,
            'payment_slip_path' => $slip instanceof UploadedFile && ! $method->isOnline() ? $slip->store('donation-slips', 'public') : null,
            'status' => $method->isOnline() ? DonationStatus::AwaitingPayment : DonationStatus::PendingVerification,
        ]);
        $donation->user()->associate($request->user());
        $donation->save();

        if (! $method->isOnline()) {
            return to_route('donate')->with('status', 'Thank you! Your donation of BDT '.number_format($donation->amount).' ('.$donation->reference().') has been submitted. It will be added to the fund once the admin verifies it. Thank you for your generous contribution!');
        }

        try {
            return redirect()->away($this->gateway->initiate($donation, $request->user(), array_filter([
                'name' => $donation->name,
                'email' => $donation->email,
                'phone' => $donation->phone,
            ])));
        } catch (PaymentGatewayException) {
            return to_route('donate')
                ->withInput()
                ->with('error', 'We could not start the payment. Please try again in a few minutes.');
        }
    }
}
