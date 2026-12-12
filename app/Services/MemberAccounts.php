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
     * Give the member a number made of the plan code, the passing year and a three-digit serial,
     * e.g. LM2012001 for the first life member who passed in 2012. Existing numbers are kept.
     */
    public function issueNumber(User $user, MembershipPlan $plan): string
    {
        if ($user->member_no !== null) {
            return $user->member_no;
        }

        $prefix = ($plan->code ?? 'GM').$this->passingYear($user);

        for ($attempt = 1; ; $attempt++) {
            $serial = User::query()
                ->where('member_no', 'like', $prefix.'%')
                ->pluck('member_no')
                ->map(fn (?string $number): int => (int) substr((string) $number, strlen($prefix)))
                ->max() ?? 0;

            try {
                $user->forceFill(['member_no' => $prefix.str_pad((string) ($serial + 1), 3, '0', STR_PAD_LEFT)])->save();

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
