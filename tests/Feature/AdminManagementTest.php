<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_a_category(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('categories.store'), [
            'name' => 'Security', 'description' => 'Security incidents', 'is_active' => '1',
        ])->assertRedirect(route('categories.index'));

        $category = Category::where('name', 'Security')->firstOrFail();
        $this->assertTrue($category->is_active);

        // Unchecked checkbox => inactive
        $this->actingAs($admin)->put(route('categories.update', $category), [
            'name' => 'Security & Safety',
        ])->assertRedirect(route('categories.index'));

        $category->refresh();
        $this->assertSame('Security & Safety', $category->name);
        $this->assertFalse($category->is_active);

        $this->actingAs($admin)->delete(route('categories.destroy', $category))->assertRedirect(route('categories.index'));
        $this->assertModelMissing($category);
    }

    public function test_category_names_must_be_unique(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'Hardware']);

        $this->actingAs($admin)->post(route('categories.store'), ['name' => 'Hardware'])
            ->assertSessionHasErrors('name');
    }

    public function test_category_with_tickets_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        Ticket::factory()->create(['category_id' => $category->id]);

        $this->actingAs($admin)->delete(route('categories.destroy', $category))
            ->assertSessionHas('error');

        $this->assertModelExists($category);
    }

    public function test_admin_can_create_a_user_with_a_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'New Agent',
            'email' => 'agent@example.com',
            'role' => 'agent',
            'department' => 'IT Support',
            'password' => 'long-password-1',
            'password_confirmation' => 'long-password-1',
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $agent = User::where('email', 'agent@example.com')->firstOrFail();
        $this->assertSame(Role::Agent, $agent->role);
        $this->assertTrue($agent->is_active);
    }

    public function test_admin_can_change_role_and_deactivate_another_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->employee()->create();

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'agent',
            // is_active omitted => deactivated
        ])->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame(Role::Agent, $user->role);
        $this->assertFalse($user->is_active);
    }

    public function test_blank_password_on_edit_keeps_the_existing_password(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->employee()->create();
        $oldHash = $user->password;

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => 'Renamed',
            'email' => $user->email,
            'role' => 'employee',
            'is_active' => '1',
            'password' => '',
        ])->assertRedirect(route('users.index'));

        $this->assertSame('Renamed', $user->fresh()->name);
        $this->assertSame($oldHash, $user->fresh()->password);
    }

    public function test_admin_cannot_demote_or_deactivate_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'employee',
            'is_active' => '1',
        ])->assertSessionHas('error');

        $this->assertSame(Role::Admin, $admin->fresh()->role);

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'admin',
        ])->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);
    }
}
