<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ModelLayout;
use Illuminate\Auth\Access\HandlesAuthorization;

class ModelLayoutPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ModelLayout');
    }

    public function view(AuthUser $authUser, ModelLayout $modelLayout): bool
    {
        return $authUser->can('View:ModelLayout');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ModelLayout');
    }

    public function update(AuthUser $authUser, ModelLayout $modelLayout): bool
    {
        return $authUser->can('Update:ModelLayout');
    }

    public function delete(AuthUser $authUser, ModelLayout $modelLayout): bool
    {
        return $authUser->can('Delete:ModelLayout');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ModelLayout');
    }

    public function restore(AuthUser $authUser, ModelLayout $modelLayout): bool
    {
        return $authUser->can('Restore:ModelLayout');
    }

    public function forceDelete(AuthUser $authUser, ModelLayout $modelLayout): bool
    {
        return $authUser->can('ForceDelete:ModelLayout');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ModelLayout');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ModelLayout');
    }

    public function replicate(AuthUser $authUser, ModelLayout $modelLayout): bool
    {
        return $authUser->can('Replicate:ModelLayout');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ModelLayout');
    }

}