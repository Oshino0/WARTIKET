<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PrintTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrintTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_eo_saves_own_print_layout_and_staff_cannot(): void
    {
        $eo = User::create(['name' => 'E', 'email' => 'e@print.test', 'password' => 'password12', 'role' => User::ROLE_EO, 'is_active' => true]);
        $staff = User::create(['name' => 'S', 'email' => 's@print.test', 'password' => 'password12', 'role' => User::ROLE_EO_STAFF, 'is_active' => true, 'eo_id' => $eo->id]);

        $this->actingAs($eo)->get(route('eo.print-template.edit'))->assertOk();
        $this->put(route('eo.print-template.update'), ['footer' => 'Dilarang refund', 'paper' => '58mm', 'qr_size' => 180])->assertSessionHasNoErrors();
        $this->assertSame('Dilarang refund', PrintTemplate::for($eo->id)['footer']);
        $this->assertFalse(PrintTemplate::for($eo->id)['show_buyer']);
        $order = \App\Models\Order::create(['order_number' => 'S-1', 'eo_id' => $eo->id, 'source' => 'ots', 'sold_by' => $staff->id,
            'buyer_name' => 'Budi', 'subtotal' => 1000, 'total' => 1000, 'status' => \App\Models\Order::SENT]);
        $this->get(route('eo.ots.receipt', $order))->assertOk()->assertSee('Cetak tiket');

        $this->actingAs($staff)->get(route('eo.print-template.edit'))->assertForbidden();
    }
}
