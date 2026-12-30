<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_way_of_typing_gives_the_same_number(): void
    {
        foreach (['812-3456-7890', '081234567890', '6281234567890', '+62 812 3456 7890', '006281234567890'] as $typed) {
            $this->assertSame('+6281234567890', Phone::normalize('62', $typed), $typed);
        }
        $this->assertSame('+60123456789', Phone::normalize('60', '0123456789'));
        $this->assertSame(['62', '81234567890'], Phone::split('081234567890'));
        $this->assertSame(['673', '8123456'], Phone::split('+6738123456'));
        $this->assertSame('(+62) 81234567890', Phone::export('+6281234567890'));
    }

    public function test_register_stores_the_country_code_and_rejects_bad_numbers(): void
    {
        $data = ['name' => 'Budi', 'email' => 'b@test.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'phone_code' => '62'];

        $this->post(route('register'), $data + ['phone' => '12'])->assertSessionHasErrors('phone');
        $this->post(route('register'), $data + ['phone' => '0812 3456 7890'])->assertSessionHasNoErrors();

        $this->assertSame('+6281234567890', User::first()->phone);
    }

    public function test_search_finds_old_and_new_formats(): void
    {
        foreach (['081234567890', '+6281234567890'] as $i => $phone) {
            Order::create(['order_number' => "T-$i", 'buyer_phone' => $phone, 'subtotal' => 1, 'total' => 1, 'status' => Order::PAID, 'source' => 'online']);
        }
        foreach (['081234567890', '+6281234567890', '6281234567890'] as $term) {
            $this->assertSame(2, Order::search($term)->count(), $term);
        }
    }
}
