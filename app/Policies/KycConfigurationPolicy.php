<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KycConfiguration;
use Illuminate\Auth\Access\HandlesAuthorization;

class KycConfigurationPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KycConfiguration');
    }

    public function view(AuthUser $authUser, KycConfiguration $kycConfiguration): bool
    {
        return $authUser->can('View:KycConfiguration');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KycConfiguration');
    }

    public function update(AuthUser $authUser, KycConfiguration $kycConfiguration): bool
    {
        return $authUser->can('Update:KycConfiguration');
    }

    public function delete(AuthUser $authUser, KycConfiguration $kycConfiguration): bool
    {
        return $authUser->can('Delete:KycConfiguration');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:KycConfiguration');
    }

    public function restore(AuthUser $authUser, KycConfiguration $kycConfiguration): bool
    {
        return $authUser->can('Restore:KycConfiguration');
    }

    public function forceDelete(AuthUser $authUser, KycConfiguration $kycConfiguration): bool
    {
        return $authUser->can('ForceDelete:KycConfiguration');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KycConfiguration');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KycConfiguration');
    }

    public function replicate(AuthUser $authUser, KycConfiguration $kycConfiguration): bool
    {
        return $authUser->can('Replicate:KycConfiguration');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KycConfiguration');
    }

}