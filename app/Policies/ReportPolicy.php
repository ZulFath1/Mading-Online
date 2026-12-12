<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function resolve(User $user, Report $report): bool
    {
        return $user->isAdmin();
    }
}
