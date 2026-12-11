<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function signInAsSuperUser(): User
    {
        $user = User::factory()->create(['role' => 'super_user']);
        $this->actingAs($user);

        return $user;
    }

    protected function signInAsAdministrator(): User
    {
        $user = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($user);

        return $user;
    }
}
