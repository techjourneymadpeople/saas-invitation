<?php

namespace App\Policies;

use App\Models\Template;
use App\Models\User;

class TemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('template-access') || $user->can('template-builder');
    }

    public function create(User $user): bool
    {
        return $user->can('template-create');
    }

    public function builder(User $user, Template $template): bool
    {
        return $user->can('template-builder') || $user->can('template-update');
    }
}
