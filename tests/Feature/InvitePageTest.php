<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvitePageTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        $user = new User();
        $user->name = 'Invite User';
        $user->username = 'invite_' . Str::lower(Str::random(6));
        $user->email = 'invite_' . Str::lower(Str::random(8)) . '@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-' . Str::upper(Str::random(6));
        $user->role = 'user';
        $user->referral_code = $user->uid;
        $user->save();

        return $user;
    }

    public function test_invite_page_renders_hero_code_panel_and_steps(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get('/invite')
            ->assertOk()
            ->assertSee('Invite friends, earn coins')
            ->assertSee('Invite friends - ', false)
            ->assertSee('You get 50 coins for every friend who joins with your code. They get 30 coins too.')
            ->assertSee('Your invite code')
            ->assertSee($user->referral_code)
            ->assertSee('Share invite')
            ->assertSee('Friends joined')
            ->assertSee('Coins earned')
            ->assertSee('How it works')
            ->assertSee('Share your code with friends.')
            ->assertSee('They sign up and type your code: they get 30 coins.')
            ->assertSee('You get 50 coins for each friend.')
            ->assertSee('Have an invite code?')
            ->assertSee('Invite codes can only be used by new accounts.');
    }
}
