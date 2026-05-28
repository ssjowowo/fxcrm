<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\VerificationLevel;
use Illuminate\Auth\Access\HandlesAuthorization;

class VerificationLevelPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:VerificationLevel');
    }

    public function view(AuthUser $authUser, VerificationLevel $verificationLevel): bool
    {
        return $authUser->can('View:VerificationLevel');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:VerificationLevel');
    }

    public function update(AuthUser $authUser, VerificationLevel $verificationLevel): bool
    {
        return $authUser->can('Update:VerificationLevel');
    }

    public function delete(AuthUser $authUser, VerificationLevel $verificationLevel): bool
    {
        return $authUser->can('Delete:VerificationLevel');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:VerificationLevel');
    }

    public function restore(AuthUser $authUser, VerificationLevel $verificationLevel): bool
    {
        return $authUser->can('Restore:VerificationLevel');
    }

    public function forceDelete(AuthUser $authUser, VerificationLevel $verificationLevel): bool
    {
        return $authUser->can('ForceDelete:VerificationLevel');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:VerificationLevel');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:VerificationLevel');
    }

    public function replicate(AuthUser $authUser, VerificationLevel $verificationLevel): bool
    {
        return $authUser->can('Replicate:VerificationLevel');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:VerificationLevel');
    }

}