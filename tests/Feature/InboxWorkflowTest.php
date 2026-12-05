<?php

namespace Tests\Feature;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Mail\TemplatedMail;
use App\Models\ContactMessage;
use App\Models\ContactMessageReply;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class InboxWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@latafa.com')->firstOrFail();
        Mail::fake();
    }

    public function test_contact_form_rejects_a_contact_that_is_neither_email_nor_bangladesh_mobile(): void
    {
        $before = ContactMessage::query()->count();

        $this->post(route('contact.submit'), ['name' => 'Visitor', 'contact' => '12345', 'message' => 'Hello'])
            ->assertSessionHasErrors('contact');

        $this->assertSame($before, ContactMessage::query()->count());
    }

    public function test_storefront_message_is_linked_and_notifies_staff(): void
    {
        Setting::setValue('mail', 'staff_alert_email', 'team@latafa.test');
        $order = Order::query()->firstOrFail();

        $this->post(route('contact.submit'), [
            'name' => 'Rumana',
            'contact' => '+880 1712-345678',
            'order_id' => strtolower($order->number),
            'message' => 'Where is my parcel?',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $message = ContactMessage::query()->latest('id')->firstOrFail();
        $this->assertSame(ContactMessage::TYPE_CONTACT, $message->type);
        $this->assertSame('01712345678', $message->phone);
        $this->assertNull($message->email);
        $this->assertSame($order->id, $message->matched_order_id);
        $this->assertSame(ContactMessage::STATUS_NEW, $message->status);

        $this->assertSame(1, $this->admin->notifications()->count());
        Mail::assertNothingSent();
    }

    public function test_staff_can_forward_a_message_to_the_alert_email(): void
    {
        Setting::setValue('mail', 'staff_alert_email', 'team@latafa.test');
        $message = ContactMessage::query()->create(['name' => 'Rumana', 'contact' => '01712345678', 'message' => 'Where is my parcel?']);
        $this->actingAs($this->admin);

        Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
            ->callAction('emailStaff')
            ->assertNotified('Forwarded to staff email');

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo('team@latafa.test'));
    }

    public function test_wholesale_form_stores_a_real_type_without_text_prefix(): void
    {
        $this->post(route('wholesale.submit'), [
            'name' => 'Boutique',
            'contact' => 'Buyer@Boutique.test',
            'message' => 'Monthly order of 40 pieces',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $message = ContactMessage::query()->latest('id')->firstOrFail();
        $this->assertSame(ContactMessage::TYPE_WHOLESALE, $message->type);
        $this->assertSame('Monthly order of 40 pieces', $message->message);
        $this->assertSame('buyer@boutique.test', $message->email);
        $this->assertNull($message->order_id);

        $this->actingAs($this->admin);
        Livewire::withQueryParams(['tab' => 'wholesale'])
            ->test(ListContactMessages::class)
            ->assertCanSeeTableRecords([$message]);
    }

    public function test_opening_a_new_message_marks_it_open_and_shows_earlier_messages(): void
    {
        $earlier = ContactMessage::query()->create(['name' => 'Mitu', 'contact' => 'mitu@example.com', 'message' => 'First question about lawn', 'created_at' => now()->subDay()]);
        $message = ContactMessage::query()->create(['name' => 'Mitu', 'contact' => 'mitu@example.com', 'message' => 'Follow up']);

        $this->actingAs($this->admin)
            ->get(ContactMessageResource::getUrl('view', ['record' => $message]))
            ->assertOk()
            ->assertSee('Follow up')
            ->assertSee('First question about lawn');

        $this->assertSame(ContactMessage::STATUS_OPEN, $message->fresh()->status);
        $this->assertNotNull($message->fresh()->opened_at);
        $this->assertSame(ContactMessage::STATUS_NEW, $earlier->fresh()->status);
    }

    public function test_email_reply_is_sent_to_the_sender_and_kept_in_the_thread(): void
    {
        $message = ContactMessage::query()->create(['name' => 'Mitu', 'contact' => 'mitu@example.com', 'message' => 'Do you ship to Sylhet?']);
        $this->actingAs($this->admin);

        Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
            ->callAction('replyEmail', ['body' => 'Yes, delivery takes 3 to 5 days.'])
            ->assertHasNoFormErrors()
            ->assertNotified('Reply sent');

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo('mitu@example.com')
            && str_contains($mail->body, 'Yes, delivery takes 3 to 5 days.')
            && str_contains($mail->body, 'Do you ship to Sylhet?'));
        $this->assertDatabaseHas('contact_message_replies', [
            'contact_message_id' => $message->id,
            'channel' => ContactMessageReply::CHANNEL_EMAIL,
            'user_id' => $this->admin->id,
        ]);
        $this->assertNotNull($message->fresh()->last_reply_at);
    }

    public function test_phone_only_sender_gets_a_whatsapp_reply_instead_of_email(): void
    {
        $message = ContactMessage::query()->create(['name' => 'Rina', 'contact' => '01811112222', 'message' => 'Price of Noor lawn?']);
        $this->actingAs($this->admin);

        Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
            ->assertActionHidden('replyEmail')
            ->callAction('replyWhatsapp', ['body' => 'It is BDT 3,450.'])
            ->assertNotified('Reply saved');

        Mail::assertNothingSent();
        $this->assertSame(ContactMessageReply::CHANNEL_WHATSAPP, $message->replies()->value('channel'));
        $this->assertSame('8801811112222', $message->whatsappNumber());
    }

    public function test_staff_can_note_assign_close_and_reopen(): void
    {
        $message = ContactMessage::query()->create(['name' => 'Rina', 'contact' => '01811112222', 'message' => 'Hello']);
        $this->actingAs($this->admin);

        Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
            ->callAction('addNote', ['body' => 'Called her, will visit Saturday'])
            ->callAction('assign', ['assigned_to' => $this->admin->id])
            ->callAction('close');

        $message->refresh();
        $this->assertSame(ContactMessage::STATUS_CLOSED, $message->status);
        $this->assertSame($this->admin->id, $message->assigned_to);
        $this->assertNull($message->last_reply_at);
        $this->assertSame(ContactMessageReply::CHANNEL_NOTE, $message->replies()->value('channel'));

        Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
            ->callAction('reopen');

        $this->assertSame(ContactMessage::STATUS_OPEN, $message->fresh()->status);
        $this->assertNull($message->fresh()->closed_at);
    }

    public function test_bulk_close_from_the_list(): void
    {
        $first = ContactMessage::query()->create(['name' => 'A', 'contact' => 'a@example.com', 'message' => 'One']);
        $second = ContactMessage::query()->create(['name' => 'B', 'contact' => 'b@example.com', 'message' => 'Two']);
        $this->actingAs($this->admin);

        Livewire::test(ListContactMessages::class)
            ->selectTableRecords([$first->id, $second->id])
            ->callAction(TestAction::make('closeSelected')->table()->bulk());

        $this->assertSame(2, ContactMessage::query()->whereKey([$first->id, $second->id])->where('status', ContactMessage::STATUS_CLOSED)->count());
    }
}
