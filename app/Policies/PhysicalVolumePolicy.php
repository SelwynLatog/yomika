<?php

namespace App\Policies;

use App\Models\PhysicalVolume;
use App\Models\User;

class PhysicalVolumePolicy
{
    public function view(User $user, PhysicalVolume $physicalVolume): bool
    {
        return $physicalVolume->user_id === $user->id;
    }

    public function update(User $user, PhysicalVolume $physicalVolume): bool
    {
        return $physicalVolume->user_id === $user->id;
    }

    public function delete(User $user, PhysicalVolume $physicalVolume): bool
    {
        return $physicalVolume->user_id === $user->id;
    }
}
