<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AddressValidationConfiguration;
use Illuminate\Auth\Access\HandlesAuthorization;

class AddressValidationConfigurationPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AddressValidationConfiguration');
    }

    public function view(AuthUser $authUser, AddressValidationConfiguration $addressValidationConfiguration): bool
    {
        return $authUser->can('View:AddressValidationConfiguration');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AddressValidationConfiguration');
    }

    public function update(AuthUser $authUser, AddressValidationConfiguration $addressValidationConfiguration): bool
    {
        return $authUser->can('Update:AddressValidationConfiguration');
    }

    public function delete(AuthUser $authUser, AddressValidationConfiguration $addressValidationConfiguration): bool
    {
        return $authUser->can('Delete:AddressValidationConfiguration');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AddressValidationConfiguration');
    }

    public function restore(AuthUser $authUser, AddressValidationConfiguration $addressValidationConfiguration): bool
    {
        return $authUser->can('Restore:AddressValidationConfiguration');
    }

    public function forceDelete(AuthUser $authUser, AddressValidationConfiguration $addressValidationConfiguration): bool
    {
        return $authUser->can('ForceDelete:AddressValidationConfiguration');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AddressValidationConfiguration');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AddressValidationConfiguration');
    }

    public function replicate(AuthUser $authUser, AddressValidationConfiguration $addressValidationConfiguration): bool
    {
        return $authUser->can('Replicate:AddressValidationConfiguration');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AddressValidationConfiguration');
    }

}