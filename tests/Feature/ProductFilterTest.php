<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Support\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductFilterTest extends TestCase
{
    use RefreshDatabase;

    private function event(string $name, int $days, ?int $price): void
    {
        $category = Category::firstOrCreate(['slug' => 'musik'], ['name' => 'Musik']);
        $product = Product::create(['category_id' => $category->id, 'name' => $name, 'slug' => strtolower($name), 'status' => Product::PUBLISHED,
            'start_at' => now()->addDays($days), 'end_at' => now()->addDays($days)->addHours(3)]);
        if ($price !== null) {
            $product->ticketTypes()->create(['name' => 'Reguler', 'price' => $price, 'quota' => 10, 'status' => 'active', 'pass_type' => 'single']);
        }
    }

    private function names(array $query): array
    {
        return $this->get(route('explore', $query))->assertOk()->viewData('products')->pluck('name')->all();
    }

    public function test_price_time_and_sort_filters(): void
    {
        $this->travelTo('2026-12-30 10:00');
        $this->event('Murah', 3, 50000);
        $this->event('Sedang', 20, 200000);
        $this->event('Mahal', 60, 500000);
        $this->event('TanpaHarga', 1, null);

        $this->assertSame(['Murah'], $this->names(['price' => 'u100']));
        $this->assertSame(['Sedang'], $this->names(['min' => '100.000', 'max' => '300000']));
        $this->assertSame(['Sedang'], $this->names(['min' => '300000', 'max' => '100000']));
        $this->assertSame(['TanpaHarga', 'Murah'], $this->names(['time' => 'week']));
        $this->assertSame(['Murah'], $this->names(['time' => 'weekend'])); // Sabtu 2 Jan
        $this->assertSame(['Mahal'], $this->names(['from' => '2027-02-01']));
        $this->assertSame(['Murah', 'Sedang', 'Mahal', 'TanpaHarga'], $this->names(['sort' => 'cheap']));
        $this->assertSame(['Mahal', 'Sedang', 'Murah', 'TanpaHarga'], $this->names(['sort' => 'expensive']));
    }

    public function test_junk_input_is_ignored(): void
    {
        $this->event('Ada', 2, 50000);

        foreach ([['min' => '-'], ['max' => '-5'], ['min' => 'abc'], ['from' => '2026-02-31'], ['sort' => 'x'], ['q' => ['a']], ['price' => ['a']]] as $query) {
            $this->assertSame(['Ada'], $this->names($query), json_encode($query));
        }
    }

    public function test_fake_phone_numbers_and_names_are_rejected(): void
    {
        foreach (['-', '0', '0000000000', '08000000000', '-----------', '+62211234567', '081111111111'] as $typed) {
            $this->assertFalse(Phone::isValid((string) Phone::normalize('62', $typed)), $typed);
        }
        $this->assertTrue(Phone::isValid(Phone::normalize('62', '0812-3456-7890')));

        $this->post(route('checkout.store'), ['buyer_name' => '---', 'buyer_email' => 'a@b', 'buyer_phone' => '0000000000'])
            ->assertSessionHasErrors(['buyer_name', 'buyer_email', 'buyer_phone']);
    }
}
