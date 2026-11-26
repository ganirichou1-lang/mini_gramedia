<?php

namespace Tests\Feature;

use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionPackagePurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_purchase_a_subscription_package(): void
    {
        $user = User::factory()->create();
        $package = SubscriptionPackage::create([
            'name' => 'Paket Premium',
            'description' => 'Akses buku premium',
            'color' => '#000000',
            'prices' => 100000,
        ]);

        $response = $this->actingAs($user)
            ->post(route('subscription-packages.purchase', $package));

        $response->assertRedirect(route('home'))
            ->assertSessionHas('success', 'Paket langganan berhasil dibeli!');

        $this->assertDatabaseHas('subscription_package_users', [
            'user_id' => $user->id,
            'subscription_package_id' => $package->id,
            'expired_date' => now()->addDays(30)->toDateString(),
        ]);
    }

    public function test_guest_cannot_purchase_a_subscription_package(): void
    {
        $package = SubscriptionPackage::create([
            'name' => 'Paket Premium',
            'description' => 'Akses buku premium',
            'color' => '#000000',
            'prices' => 100000,
        ]);

        $response = $this->post(route('subscription-packages.purchase', $package));

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('subscription_package_users', 0);
    }
}
