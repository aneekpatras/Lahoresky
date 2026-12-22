<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** "role" is not mass-assignable, so it is set here, after the form was validated against User::ROLES. */
    protected function handleRecordCreation(array $data): Model
    {
        $role = $data['role'];
        unset($data['role']);

        $user = new User($data);
        $user->role = in_array($role, array_keys(User::ROLES), true) ? $role : 'none';
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }
}
