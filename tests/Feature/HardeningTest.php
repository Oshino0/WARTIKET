<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_reset_by_email(): void
    {
        Notification::fake();
        $user = User::create(['name' => 'E', 'email' => 'e@reset.test', 'password' => 'password12',
            'role' => User::ROLE_EO, 'is_active' => true]);

        $this->get(route('password.request'))->assertOk();
        $this->post(route('password.email'), ['email' => 'tidak-ada@reset.test'])->assertSessionHas('status');
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email,
            'password' => 'sandi-baru-123', 'password_confirmation' => 'sandi-baru-123'])->assertRedirect(route('home'));
        $this->assertTrue(Hash::check('sandi-baru-123', $user->refresh()->password));
    }

    public function test_headers_are_set_and_array_query_does_not_crash(): void
    {
        $this->get('/explore?q[]=a&category[]=b')->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
