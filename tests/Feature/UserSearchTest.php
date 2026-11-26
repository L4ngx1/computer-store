<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSearchTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $attrs): User
    {
        $user = new User();
        $user->forceFill($attrs)->save();

        return $user;
    }

    public function test_admin_can_search_users_by_name(): void
    {
        $admin = $this->createUser([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->createUser([
            'name' => 'Nguyen Van A',
            'email' => 'nva@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->createUser([
            'name' => 'Tran Thi B',
            'email' => 'ttb@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $response = $this->actingAs($admin)->get('/admin/users?search=Nguyen');

        $response->assertStatus(200);
        $response->assertSee('Nguyen Van A');
        $response->assertDontSee('Tran Thi B');
    }

    public function test_admin_can_search_users_by_email(): void
    {
        $admin = $this->createUser([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->createUser([
            'name' => 'Nguyen Van A',
            'email' => 'nva@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->createUser([
            'name' => 'Tran Thi B',
            'email' => 'ttb@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $response = $this->actingAs($admin)->get('/admin/users?search=ttb@example.com');

        $response->assertStatus(200);
        $response->assertSee('Tran Thi B');
        $response->assertDontSee('Nguyen Van A');
    }
}
