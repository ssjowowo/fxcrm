<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DocumentRequirement;
use Illuminate\Auth\Access\HandlesAuthorization;

class DocumentRequirementPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DocumentRequirement');
    }

    public function view(AuthUser $authUser, DocumentRequirement $documentRequirement): bool
    {
        return $authUser->can('View:DocumentRequirement');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DocumentRequirement');
    }

    public function update(AuthUser $authUser, DocumentRequirement $documentRequirement): bool
    {
        return $authUser->can('Update:DocumentRequirement');
    }

    public function delete(AuthUser $authUser, DocumentRequirement $documentRequirement): bool
    {
        return $authUser->can('Delete:DocumentRequirement');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DocumentRequirement');
    }

    public function restore(AuthUser $authUser, DocumentRequirement $documentRequirement): bool
    {
        return $authUser->can('Restore:DocumentRequirement');
    }

    public function forceDelete(AuthUser $authUser, DocumentRequirement $documentRequirement): bool
    {
        return $authUser->can('ForceDelete:DocumentRequirement');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DocumentRequirement');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DocumentRequirement');
    }

    public function replicate(AuthUser $authUser, DocumentRequirement $documentRequirement): bool
    {
        return $authUser->can('Replicate:DocumentRequirement');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DocumentRequirement');
    }

}