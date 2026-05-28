<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Jurisdiction;
use Illuminate\Auth\Access\HandlesAuthorization;

class JurisdictionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Jurisdiction');
    }

    public function view(AuthUser $authUser, Jurisdiction $jurisdiction): bool
    {
        return $authUser->can('View:Jurisdiction');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Jurisdiction');
    }

    public function update(AuthUser $authUser, Jurisdiction $jurisdiction): bool
    {
        return $authUser->can('Update:Jurisdiction');
    }

    public function delete(AuthUser $authUser, Jurisdiction $jurisdiction): bool
    {
        return $authUser->can('Delete:Jurisdiction');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Jurisdiction');
    }

    public function restore(AuthUser $authUser, Jurisdiction $jurisdiction): bool
    {
        return $authUser->can('Restore:Jurisdiction');
    }

    public function forceDelete(AuthUser $authUser, Jurisdiction $jurisdiction): bool
    {
        return $authUser->can('ForceDelete:Jurisdiction');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Jurisdiction');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Jurisdiction');
    }

    public function replicate(AuthUser $authUser, Jurisdiction $jurisdiction): bool
    {
        return $authUser->can('Replicate:Jurisdiction');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Jurisdiction');
    }

}