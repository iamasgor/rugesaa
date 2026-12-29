<?php

namespace App\Services;

use App\Models\MembershipPlan;
use App\Models\User;
use App\Notifications\MemberLoginDetails;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Issues member numbers and login details once a membership is activated.
 */
class MemberAccounts
{
    /**
     * Give the member a number made of the plan code, a four-digit serial and the passing year,
     * e.g. LM-0001-2012. Each plan code has its own serial, whatever the passing year, which
     * continues from the highest serial already issued for that code. Existing numbers are kept.
     */
    public function issueNumber(User $user, MembershipPlan $plan): string
    {
        if ($user->member_no !== null) {
            return $user->member_no;
        }

        $code = $plan->code ?? 'GM';
        $passingYear = $this->passingYear($user);

        for ($attempt = 1; ; $attempt++) {
            $serial = User::query()
                ->where('member_no', 'like', $code.'-%-%')
                ->pluck('member_no')
                ->map(fn (?string $number): int => preg_match('/^'.preg_quote($code, '/').'-(\d+)-\d{4}$/', (string) $number, $matches) === 1 ? (int) $matches[1] : 0)
                ->max() ?? 0;

            try {
                $user->forceFill(['member_no' => $code.'-'.str_pad((string) ($serial + 1), 4, '0', STR_PAD_LEFT).'-'.$passingYear])->save();

                return (string) $user->member_no;
            } catch (UniqueConstraintViolationException $exception) {
                // Another member took the same number at the same moment; try the next one.
                if ($attempt >= 3) {
                    throw $exception;
                }
            }
        }
    }

    /**
     * Set a new random six-digit password and send it with the member number by email and SMS.
     * Once active, the member also counts as having a verified email.
     */
    public function sendLoginDetails(User $user): void
    {
        $password = (string) random_int(100000, 999999);

        $user->forceFill([
            'password' => $password,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $user->notify(new MemberLoginDetails($user->memberNumber(), $password));
    }

    private function passingYear(User $user): string
    {
        $batch = (string) $user->profile?->batch;

        return preg_match('/^(\d{4})/', $batch, $matches) === 1 ? $matches[1] : (string) now()->year;
    }
}
