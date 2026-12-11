<?php

namespace App\Http\Controllers;

use App\Enums\AdvertisementSize;
use App\Enums\DonationPaymentMethod;
use App\Enums\DonationStatus;
use App\Enums\SitePage;
use App\Exceptions\PaymentGatewayException;
use App\Http\Requests\StoreAdvertisementRequest;
use App\Models\Advertisement;
use App\Services\PayStationGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class AdvertisementController extends Controller
{
    public function __construct(private readonly PayStationGateway $gateway) {}

    public function show(): View
    {
        return view('pages.advertise', [
            'content' => SitePage::Donate->content(),
            'sizes' => AdvertisementSize::cases(),
            'paymentMethods' => DonationPaymentMethod::cases(),
        ]);
    }

    /**
     * Online payments go to PayStation; bank payments are saved for an admin to verify.
     */
    public function store(StoreAdvertisementRequest $request): RedirectResponse
    {
        $method = $request->paymentMethod();
        $artwork = $request->file('artwork');
        $slip = $request->file('payment_slip');

        $advertisement = Advertisement::query()->create([
            ...$request->safe()->except(['artwork', 'payment_slip']),
            'email' => $request->string('email')->lower()->toString(),
            'artwork_path' => $artwork instanceof UploadedFile ? $artwork->store('advertisement-artworks', 'public') : null,
            'payment_slip_path' => $slip instanceof UploadedFile && ! $method->isOnline() ? $slip->store('advertisement-slips', 'public') : null,
            'status' => $method->isOnline() ? DonationStatus::AwaitingPayment : DonationStatus::PendingVerification,
        ]);

        if (! $method->isOnline()) {
            return to_route('advertise')->with('status', 'Thank you! Your advertisement application ('.$advertisement->reference().') has been submitted. The administration will review your application, artwork and payment details and let you know the decision.');
        }

        try {
            return redirect()->away($this->gateway->initiate($advertisement, null, [
                'name' => $advertisement->contact_person,
                'email' => $advertisement->email,
                'phone' => $advertisement->phone,
            ]));
        } catch (PaymentGatewayException) {
            return to_route('advertise')
                ->withInput()
                ->with('error', 'We could not start the payment. Please try again in a few minutes.');
        }
    }
}
