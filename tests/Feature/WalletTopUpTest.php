<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class WalletTopUpTest extends TestCase
{
    use RefreshDatabase;

    protected User $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->client = User::factory()->create();
        $this->client->assignRole('client');
    }

    public function test_client_can_top_up_wallet_with_card(): void
    {
        $this->actingAs($this->client);

        Volt::test('wallet')
            ->set('amount', '1500')
            ->set('cardNumber', '4111 1111 1111 1111')
            ->set('cardExpiry', now()->addYear()->format('m/y'))
            ->set('cardCvc', '123')
            ->call('proceedToConfirm')
            ->assertSet('step', 'confirm')
            ->call('confirmTopUp')
            ->assertSet('step', 'processing')
            ->call('finishTopUp')
            ->assertSet('step', 'success');

        $this->assertSame(1500.0, (float) $this->client->fresh()->getBalance());
    }

    public function test_declined_card_does_not_change_balance(): void
    {
        $this->actingAs($this->client);

        Volt::test('wallet')
            ->set('amount', '1000')
            ->set('cardNumber', '4111 1111 1111 0000')
            ->set('cardExpiry', now()->addYear()->format('m/y'))
            ->set('cardCvc', '123')
            ->call('proceedToConfirm')
            ->call('confirmTopUp')
            ->call('finishTopUp')
            ->assertSet('step', 'failed');

        $this->assertSame(0.0, (float) $this->client->fresh()->getBalance());
    }

    public function test_zero_amount_is_rejected(): void
    {
        $this->actingAs($this->client);

        Volt::test('wallet')
            ->set('amount', '0')
            ->set('cardNumber', '4111 1111 1111 1111')
            ->set('cardExpiry', now()->addYear()->format('m/y'))
            ->set('cardCvc', '123')
            ->call('proceedToConfirm')
            ->assertHasErrors(['amount']);
    }
}
