@php
    use App\Enums\MembershipStatus;

    $user = $membership->user;
    $pendingRegistration = $membership->eventRegistrations->first(fn ($registration) => $registration->needsPayment());
    $totalDue = $pendingRegistration?->paymentAmount() ?? $membership->amount;
@endphp

<x-layouts.site title="Membership application">
    <div class="mx-auto flex max-w-xl flex-col gap-6 px-4 pt-14 pb-28 sm:px-8">
        <span class="font-mono text-[13px] tracking-wider text-amber-deep">Membership application</span>
        <h1 class="text-[clamp(36px,4vw,52px)] leading-none font-extrabold tracking-tight">
            @switch($membership->status)
                @case(MembershipStatus::PendingPayment) Complete your payment @break
                @case(MembershipStatus::PendingVerification) Registration received @break
                @case(MembershipStatus::Active) Your membership is active @break
                @default Membership {{ strtolower($membership->status->getLabel()) }}
            @endswitch
        </h1>

        <div class="flex flex-col gap-6 rounded-sm border border-line bg-card p-6 sm:p-10">
            <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-3 text-[15px]">
                <dt class="text-muted">Name</dt>
                <dd class="font-semibold">{{ $user->name }}</dd>
                <dt class="text-muted">Mobile</dt>
                <dd class="font-semibold">{{ $user->profile?->phone }}</dd>
                <dt class="text-muted">Membership</dt>
                <dd class="font-semibold">{{ $membership->plan->name }} · BDT {{ number_format($membership->amount) }}</dd>
                @foreach ($membership->eventRegistrations as $registration)
                    <dt class="text-muted">Event</dt>
                    <dd class="font-semibold">{{ $registration->event->title }} · {{ $registration->status->getLabel() }}</dd>
                @endforeach
                <dt class="text-muted">Status</dt>
                <dd class="font-semibold">{{ $membership->status->getLabel() }}</dd>
                @if ($user->member_no)
                    <dt class="text-muted">Member ID</dt>
                    <dd class="font-mono font-semibold">{{ $user->member_no }}</dd>
                @endif
            </dl>

            @switch($membership->status)
                @case(MembershipStatus::PendingPayment)
                    <p class="text-[15px] leading-normal text-body">Your details are saved. Pay to complete your registration.</p>
                    <form method="POST" action="{{ $payUrl }}">
                        @csrf
                        <x-form.button class="w-full">Pay BDT {{ number_format($totalDue) }} with PayStation</x-form.button>
                    </form>
                    @break
                @case(MembershipStatus::PendingVerification)
                    <p class="text-[15px] leading-normal text-body">Thank you. The committee will check your details against department records. Once you're verified, we'll send your member ID and password by SMS{{ $user->email ? ' and email' : '' }}.</p>
                    @break
                @case(MembershipStatus::Active)
                    <p class="text-[15px] leading-normal text-body">Your member ID and password were sent by SMS{{ $user->email ? ' and email' : '' }}.</p>
                    <a href="{{ route('login') }}" class="flex min-h-14 items-center justify-center rounded-xs bg-forest px-7 text-[17px] font-extrabold text-paper no-underline hover:bg-ink hover:text-paper">Log in</a>
                    @break
                @case(MembershipStatus::Rejected)
                    <p class="text-[15px] leading-normal text-body">{{ $membership->rejection_reason }}</p>
                    <p class="text-[15px]">Questions? <a href="{{ route('contact') }}">Contact the committee</a>.</p>
                    @break
            @endswitch
        </div>

        <p class="text-sm text-muted">Keep this page's link to check your application later.</p>
    </div>
</x-layouts.site>
