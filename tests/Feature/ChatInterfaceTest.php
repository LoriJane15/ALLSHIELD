<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ChatConversationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatInterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_navigation_renders_in_vertical_and_horizontal_layouts(): void
    {
        foreach (['lgu', 'admin', 'afp'] as $role) {
            $user = User::factory()->role($role)->create();
            $this->actingAs($user)->get(route('chat.index'))
                ->assertOk()
                ->assertSee('Messages')
                ->assertSee('icon-bubbles', false)
                ->assertSee('data-chat-nav-badge', false)
                ->assertSee('data-chat', false);
        }
    }

    public function test_conversation_unread_badge_and_optional_document_selector_markers_render(): void
    {
        $first = User::factory()->role('lgu')->create();
        $second = User::factory()->role('admin')->create();
        $conversation = app(ChatConversationService::class)->start($first, $second->id);

        $this->actingAs($first)->get(route('chat.conversations.show', $conversation))
            ->assertOk()
            ->assertSee('data-conversation-unread', false)
            ->assertSee('data-read-url', false)
            ->assertDontSee('data-document-picker=', false);
    }

    public function test_eligible_roles_share_the_optional_picker_without_a_native_document_dropdown(): void
    {
        $battalion = User::factory()->role('39th_ib')->create();
        foreach (['japic', 'pswdo'] as $role) {
            $recipient = User::factory()->role($role)->create();
            $conversation = app(ChatConversationService::class)->start($battalion, $recipient->id);

            $this->actingAs($recipient)->get(route('chat.conversations.show', $conversation))
                ->assertOk()
                ->assertSee('placeholder="Search reference document"', false)
                ->assertSee('icon-magnifier', false)
                ->assertSee(route('chat.conversations.document-references.index', $conversation))
                ->assertSee('type="hidden" name="document_reference"', false)
                ->assertSee('data-document-panel hidden', false)
                ->assertSee('aria-label="Remove document reference"', false)
                ->assertDontSee('Reference Document (Optional)')
                ->assertDontSee('data-document-toggle', false)
                ->assertDontSee('Only documents this recipient is responsible for')
                ->assertDontSee('<select id="chat-document-reference"', false)
                ->assertSee('data-document-selected hidden', false);
        }
    }

    public function test_clear_conversation_and_message_empty_states_render(): void
    {
        $first = User::factory()->role('lgu')->create();
        $second = User::factory()->role('admin')->create();

        $this->actingAs($first)->get(route('chat.index'))
            ->assertOk()
            ->assertSee('You have no conversations yet.')
            ->assertSee('Select an account to start a private conversation.');

        $conversation = app(ChatConversationService::class)->start($first, $second->id);
        $this->get(route('chat.conversations.show', $conversation))
            ->assertOk()
            ->assertSee('No messages yet. Send the first message.');
    }

    public function test_all_supported_roles_receive_the_same_chat_interface_markers(): void
    {
        foreach (array_keys(config('shield.roles')) as $role) {
            $user = User::factory()->role($role)->create();
            $this->actingAs($user)->get(route('chat.index'))
                ->assertOk()
                ->assertSee('data-start-conversation', false)
                ->assertSee('data-conversation-list', false)
                ->assertSee('Only you and the selected account can view its messages.');
        }
    }
}
