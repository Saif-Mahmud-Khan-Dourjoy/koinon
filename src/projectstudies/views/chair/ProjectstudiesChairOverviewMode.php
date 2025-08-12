<?php

namespace koinon\projectstudies\views\chair;

enum ProjectstudiesChairOverviewMode: string
{
    case Ongoing = 'ongoing';
    case PendingReview = 'pending';
    case Finished = 'finished';

    public static function tryFromSafe(int|string|null $value): ?ProjectstudiesChairOverviewMode
    {
        if (is_null($value)) {
            return null;
        }
        return ProjectstudiesChairOverviewMode::tryFrom($value);
    }
}
