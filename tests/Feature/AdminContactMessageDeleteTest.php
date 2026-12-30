<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Message;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminContactMessageDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_delete_one_message(): void
    {
        $admin = $this->superAdmin();
        $keep = $this->makeMessage('keep@example.com', 'Keep this message');
        $remove = $this->makeMessage('remove@example.com', 'Delete this message');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact.list'))
            ->assertOk()
            ->assertSee(__('messages.delete_all'))
            ->assertSee(route('admin.contact.delete', $remove->id), false);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact.show', $remove->id))
            ->assertOk()
            ->assertSee(route('admin.contact.delete', $remove->id), false);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.contact.delete', $remove->id))
            ->assertRedirect()
            ->assertSessionHas('success', __('messages.deleted'));

        $this->assertDatabaseMissing('messages', ['id' => $remove->id]);
        $this->assertDatabaseHas('messages', ['id' => $keep->id]);
    }

    public function test_super_admin_can_delete_all_messages(): void
    {
        $admin = $this->superAdmin();
        $this->makeMessage('one@example.com', 'First bot message');
        $this->makeMessage('two@example.com', 'Second bot message');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact.list', ['search' => 'First']))
            ->assertOk();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.contact.deleteAll'))
            ->assertRedirect(route('admin.contact.list'))
            ->assertSessionHas('success', __('messages.deleted_all'));

        $this->assertSame(0, Message::query()->count());
    }

    public function test_super_admin_gets_an_error_when_the_message_is_missing(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.contact.delete', 9999))
            ->assertRedirect(route('admin.contact.list'))
            ->assertSessionHas('error', __('messages.delete_failed'));
    }

    public function test_operations_admin_can_view_messages_but_cannot_delete_them(): void
    {
        $admin = $this->operationsAdmin();
        $message = $this->makeMessage('ops@example.com', 'Visible to operations');

        $this->assertTrue($admin->allows('messages'));
        $this->assertFalse($admin->allows('messages_delete'));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact.list'))
            ->assertOk()
            ->assertDontSee(__('messages.delete_all'))
            ->assertDontSee(route('admin.contact.delete', $message->id), false)
            ->assertDontSee(route('admin.contact.deleteAll'), false);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact.show', $message->id))
            ->assertOk()
            ->assertDontSee(route('admin.contact.delete', $message->id), false);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.contact.delete', $message->id))
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.contact.deleteAll'))
            ->assertForbidden();

        $this->assertDatabaseHas('messages', ['id' => $message->id]);
    }

    public function test_guest_cannot_delete_messages(): void
    {
        $message = $this->makeMessage('guest@example.com', 'Guest cannot delete');

        $this->post(route('admin.contact.delete', $message->id))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.contact.deleteAll'))
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('messages', ['id' => $message->id]);
    }

    public function test_messages_delete_permission_is_granted_to_super_admin_only(): void
    {
        $super = $this->superAdmin();
        $operations = $this->operationsAdmin();

        $this->assertTrue($super->allows('messages_delete'));
        $this->assertFalse($operations->allows('messages_delete'));
        $this->assertDatabaseHas('permissions', ['key' => 'messages_delete']);
    }

    protected function makeMessage(string $email, string $body): Message
    {
        return Message::query()->create([
            'name' => 'Contact Sender',
            'email' => $email,
            'phone' => '01000000000',
            'message' => $body,
        ]);
    }

    protected function operationsAdmin(): Admin
    {
        return Admin::query()->create([
            'username' => 'ops-messages',
            'email' => 'ops-messages@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => AdminAccess::roleId(AdminAccess::OPERATIONS),
        ]);
    }

    protected function superAdmin(): Admin
    {
        return Admin::query()->create([
            'username' => 'super-messages',
            'email' => 'super-messages@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => AdminAccess::roleId(AdminAccess::SUPER),
        ]);
    }
}
