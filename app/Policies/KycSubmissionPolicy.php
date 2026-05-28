<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KycSubmission;
use Illuminate\Auth\Access\HandlesAuthorization;

class KycSubmissionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KycSubmission');
    }

    public function view(AuthUser $authUser, KycSubmission $kycSubmission): bool
    {
        return $authUser->can('View:KycSubmission');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KycSubmission');
    }

    public function update(AuthUser $authUser, KycSubmission $kycSubmission): bool
    {
        return $authUser->can('Update:KycSubmission');
    }

    public function delete(AuthUser $authUser, KycSubmission $kycSubmission): bool
    {
        return $authUser->can('Delete:KycSubmission');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:KycSubmission');
    }

    public function restore(AuthUser $authUser, KycSubmission $kycSubmission): bool
    {
        return $authUser->can('Restore:KycSubmission');
    }

    public function forceDelete(AuthUser $authUser, KycSubmission $kycSubmission): bool
    {
        return $authUser->can('ForceDelete:KycSubmission');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KycSubmission');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KycSubmission');
    }

    public function replicate(AuthUser $authUser, KycSubmission $kycSubmission): bool
    {
        return $authUser->can('Replicate:KycSubmission');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KycSubmission');
    }

}