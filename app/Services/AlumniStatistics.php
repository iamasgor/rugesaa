<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Models\Membership;
use Illuminate\Support\Collection;

/**
 * Counts registered members by category (general, life, youth) and passing year for the home page.
 * A member counts once, in the category of their newest paid membership: active, or paid and
 * waiting for the committee. Unpaid, rejected and expired memberships are left out.
 */
class AlumniStatistics
{
    /**
     * Membership plan codes and the category they count towards.
     */
    public const array CATEGORIES = [
        'GM' => 'general',
        'LM' => 'life',
        'YM' => 'youth',
    ];

    /**
     * @return array{totals: array{general: int, life: int, youth: int}, years: list<array{year: int, general: int, life: int, youth: int, total: int}>}
     */
    public function overview(): array
    {
        $members = Membership::query()
            ->whereIn('status', [MembershipStatus::Active, MembershipStatus::PendingVerification])
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with(['plan:id,code', 'user.profile:id,user_id,batch'])
            ->orderBy('id')
            ->get()
            ->keyBy('user_id')
            ->map(fn (Membership $membership): array => [
                'category' => self::CATEGORIES[$membership->plan->code ?? ''] ?? null,
                'year' => $this->passingYear($membership->user->profile?->batch),
            ])
            ->filter(fn (array $member): bool => $member['category'] !== null)
            ->values();

        $years = $members
            ->filter(fn (array $member): bool => $member['year'] !== null)
            ->groupBy('year')
            ->map(fn (Collection $group, int $year): array => [
                'year' => $year,
                ...$this->countByCategory($group->pluck('category')->all()),
                'total' => $group->count(),
            ])
            ->sortKeysDesc()
            ->values()
            ->all();

        return [
            'totals' => $this->countByCategory($members->pluck('category')->all()),
            'years' => array_values($years),
        ];
    }

    /**
     * @param  array<array-key, string|null>  $categories
     * @return array{general: int, life: int, youth: int}
     */
    private function countByCategory(array $categories): array
    {
        $counts = collect($categories)->countBy();

        return [
            'general' => (int) $counts->get('general', 0),
            'life' => (int) $counts->get('life', 0),
            'youth' => (int) $counts->get('youth', 0),
        ];
    }

    /**
     * The passing year from the profile, e.g. "2012", or the first year of an older "2008-09" batch.
     */
    private function passingYear(?string $batch): ?int
    {
        return preg_match('/^(\d{4})/', (string) $batch, $matches) === 1 ? (int) $matches[1] : null;
    }
}
