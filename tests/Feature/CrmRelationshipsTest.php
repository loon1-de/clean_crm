<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CrmRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_deal_writes_require_a_contact_in_the_current_workspace(): void
    {
        $user = User::factory()->create();
        $contact = $this->createContact($user);
        $otherContact = $this->createContact(User::factory()->create());
        $deal = $this->createDeal($contact);
        $attributes = ['contact_id' => $otherContact->id, 'title' => 'Renewal', 'stage' => 'new'];

        $this->actingAs($user)->post(route('deals.store'), $attributes)->assertSessionHasErrors('contact_id');
        $this->put(route('deals.update', $deal), $attributes)->assertSessionHasErrors('contact_id');

        $this->assertDatabaseCount('deals', 1);
        $this->assertDatabaseHas('deals', ['id' => $deal->id, 'contact_id' => $contact->id]);
    }

    public function test_activity_writes_require_a_deal_in_the_current_workspace(): void
    {
        $user = User::factory()->create();
        $deal = $this->createDeal($this->createContact($user));
        $otherDeal = $this->createDeal($this->createContact(User::factory()->create()));

        $this->actingAs($user)->post(route('activities.store'), [
            'deal_id' => $otherDeal->id,
            'type' => 'note',
        ])->assertSessionHasErrors('deal_id');

        $this->post(route('activities.store'), [
            'deal_id' => $deal->id,
            'type' => 'note',
        ])->assertRedirect(route('deals.index'));

        $this->assertDatabaseCount('activities', 1);
        $this->assertDatabaseHas('activities', ['tenant_id' => $user->tenant_id, 'deal_id' => $deal->id]);
    }

    public function test_database_requires_a_contact_in_the_same_tenant_as_the_deal(): void
    {
        $contact = $this->createContact(User::factory()->create());
        $otherUser = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('deals')->insert([
            'tenant_id' => $otherUser->tenant_id,
            'contact_id' => $contact->id,
            'title' => 'Renewal',
        ]);
    }

    public function test_database_requires_a_deal_in_the_same_tenant_as_the_activity(): void
    {
        $deal = $this->createDeal($this->createContact(User::factory()->create()));
        $otherUser = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('activities')->insert([
            'tenant_id' => $otherUser->tenant_id,
            'deal_id' => $deal->id,
            'type' => 'note',
        ]);
    }

    public function test_archiving_a_contact_preserves_deal_history_and_revenue(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $contact = $this->createContact($user);
        $deal = $this->createDeal($contact, ['stage' => 'won', 'amount' => 125.50]);
        $deal->activities()->create([
            'tenant_id' => $user->tenant_id,
            'type' => 'note',
            'note' => 'Renewal confirmed',
        ]);

        $this->actingAs($user)->delete(route('contacts.destroy', $contact))
            ->assertRedirect(route('contacts.index'));
        $this->assertSoftDeleted($contact);
        $this->get(route('contacts.index'))->assertOk()->assertDontSee($contact->name);
        $this->get(route('deals.show', $deal))->assertOk()->assertSee($contact->name)->assertSee('Renewal confirmed');
        $this->get(route('dashboard'))->assertOk()->assertViewHas('totalRevenue', fn ($total) => (float) $total === 125.50);

        $attributes = ['contact_id' => $contact->id, 'title' => 'Renewal updated', 'stage' => 'won', 'amount' => 125.50];
        $this->get(route('deals.edit', $deal))->assertOk()->assertSee($contact->name.' (archived)');
        $this->put(route('deals.update', $deal), $attributes)->assertRedirect(route('deals.index'));
        $this->assertDatabaseHas('deals', ['id' => $deal->id, 'title' => 'Renewal updated']);
        $this->post(route('deals.store'), $attributes)->assertSessionHasErrors('contact_id');
    }

    public function test_deal_writes_reject_unknown_stages_and_legacy_stages_stay_visible(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $contact = $this->createContact($user);
        $deal = $this->createDeal($contact, ['stage' => 'quoted', 'title' => 'Legacy renewal']);
        $attributes = ['contact_id' => $contact->id, 'title' => 'New renewal', 'stage' => 'unknown'];

        $this->actingAs($user)->post(route('deals.store'), $attributes)->assertSessionHasErrors('stage');
        $this->put(route('deals.update', $deal), $attributes)->assertSessionHasErrors('stage');
        $this->get(route('deals.index'))->assertOk()->assertSee('Legacy renewal')->assertSee('choose a stage');

        $attributes['stage'] = 'progress';
        $this->post(route('deals.store'), $attributes)->assertRedirect(route('deals.index'));
        $this->put(route('deals.update', $deal), $attributes)->assertRedirect(route('deals.index'));
        $this->assertDatabaseCount('deals', 2);
        $this->assertDatabaseHas('deals', ['id' => $deal->id, 'stage' => 'progress']);
    }

    private function createContact(User $user): Contact
    {
        return Contact::create(['tenant_id' => $user->tenant_id, 'name' => 'Acme contact']);
    }

    private function createDeal(Contact $contact, array $attributes = []): Deal
    {
        return Deal::create($attributes + [
            'tenant_id' => $contact->tenant_id,
            'contact_id' => $contact->id,
            'title' => 'Acme renewal',
        ]);
    }
}
