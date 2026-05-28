<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SystemEvent;
use Illuminate\Auth\Access\HandlesAuthorization;

class SystemEventPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SystemEvent');
    }

    public function view(AuthUser $authUser, SystemEvent $systemEvent): bool
    {
        return $authUser->can('View:SystemEvent');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SystemEvent');
    }

    public function update(AuthUser $authUser, SystemEvent $systemEvent): bool
    {
        return $authUser->can('Update:SystemEvent');
    }

    public function delete(AuthUser $authUser, SystemEvent $systemEvent): bool
    {
        return $authUser->can('Delete:SystemEvent');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SystemEvent');
    }

    public function restore(AuthUser $authUser, SystemEvent $systemEvent): bool
    {
        return $authUser->can('Restore:SystemEvent');
    }

    public function forceDelete(AuthUser $authUser, SystemEvent $systemEvent): bool
    {
        return $authUser->can('ForceDelete:SystemEvent');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SystemEvent');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SystemEvent');
    }

    public function replicate(AuthUser $authUser, SystemEvent $systemEvent): bool
    {
        return $authUser->can('Replicate:SystemEvent');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SystemEvent');
    }

}