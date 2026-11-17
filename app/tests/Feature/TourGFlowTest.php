<?php

namespace Tests\Feature;

use App\Models\GameInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TourGFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_logs_in_and_can_log_out_only_via_post(): void
    {
        $user = User::factory()->create(['password' => Hash::make('uji-login-aman')]);

        $this->get('/permainan')->assertRedirect(route('login'));
        $this->post('/proses_login', [
            'username' => $user->username,
            'password' => 'uji-login-aman',
        ])->assertRedirect(route('permainan'));
        $this->assertAuthenticatedAs($user);

        $this->get('/permainan?sport=Tennis')->assertOk()->assertSee('Ajak teman bermain');
        $this->get('/admin')->assertForbidden();
        $this->get('/logout')->assertMethodNotAllowed();
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/login')->post('/proses_login', [
                'username' => 'belum-terdaftar',
                'password' => 'kata-sandi-salah',
            ])->assertSessionHasErrors('username');
        }

        $this->post('/proses_login', [
            'username' => 'belum-terdaftar',
            'password' => 'kata-sandi-salah',
        ])->assertTooManyRequests();
    }

    #[DataProvider('responses')]
    public function test_invitation_is_visible_and_only_the_recipient_can_respond_once(string $response, string $label): void
    {
        [$organizer, $recipient, $outsider] = User::factory()->count(3)->create()->all();

        $details = [
            'sport' => 'Tennis',
            'username' => $recipient->username,
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'location' => 'Lapangan Pango',
            'organizer_id' => $outsider->id,
            'status' => 'accepted',
        ];
        $this->actingAs($organizer)->post('/permainan', $details)->assertRedirect(route('aktivitas'));
        $this->post('/permainan', $details)->assertSessionHas('status', 'Ajakan ini sudah dikirim.');

        $invitation = GameInvitation::sole();
        $this->assertSame($organizer->id, $invitation->organizer_id);
        $this->assertSame($recipient->id, $invitation->recipient_id);
        $this->assertSame('pending', $invitation->status);

        $this->get('/aktivitas')->assertOk()->assertSee('Lapangan Pango');
        $replyUrl = route('pemberitahuan.respond', $invitation);
        $this->post($replyUrl, ['response' => $response])->assertForbidden();

        $this->actingAs($outsider)->get('/aktivitas')->assertOk()->assertDontSee('Lapangan Pango');
        $this->get('/pemberitahuan')->assertOk()->assertDontSee('Lapangan Pango');
        $this->post($replyUrl, ['response' => $response])->assertForbidden();

        $this->actingAs($recipient)->get('/pemberitahuan')->assertOk()->assertSee('Lapangan Pango');
        $this->from('/pemberitahuan')->post($replyUrl, ['response' => 'pending'])
            ->assertSessionHasErrors('response');
        $this->post($replyUrl, ['response' => $response])->assertRedirect(route('pemberitahuan'));
        $this->post($replyUrl, ['response' => $response === 'accepted' ? 'declined' : 'accepted'])
            ->assertSessionHas('status', 'Ajakan ini sudah dijawab.');
        $this->assertSame($response, $invitation->fresh()->status);
        $this->get('/pemberitahuan')->assertOk()->assertSee($label);
        $this->actingAs($organizer)->get('/aktivitas')->assertOk()->assertSee($label);
    }

    public static function responses(): array
    {
        return [
            'accept' => ['accepted', 'Diterima'],
            'decline' => ['declined', 'Ditolak'],
        ];
    }

    public function test_invitation_validates_sport_recipient_schedule_and_location(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from('/permainan')->post('/permainan', [
            'sport' => 'Unknown',
            'username' => $user->username,
            'scheduled_at' => now()->subDay()->format('Y-m-d\TH:i'),
            'location' => '',
        ])->assertSessionHasErrors(['sport', 'scheduled_at', 'location']);

        $this->post('/permainan', [
            'sport' => 'Badminton',
            'username' => $user->username,
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'location' => 'Lapangan Pango',
        ])->assertSessionHasErrors('username');
        $this->assertDatabaseCount('game_invitations', 0);
    }

    public function test_legacy_activity_is_only_visible_to_its_owner(): void
    {
        [$owner, $outsider] = User::factory()->count(2)->create()->all();

        DB::table('games')->insert([
            'id_user' => $owner->id,
            'Teman' => 'Teman Lama',
            'Jadwal' => 'Jumat sore',
            'Lokasi' => 'Lapangan Lama',
        ]);

        $this->actingAs($owner)->get('/aktivitas')->assertOk()->assertSee('Lapangan Lama');
        $this->actingAs($outsider)->get('/aktivitas')->assertOk()->assertDontSee('Lapangan Lama');
    }

    public function test_account_creation_prompts_for_a_password_and_preserves_admin_access(): void
    {
        $this->artisan('tourg:user pengelola pengelola@example.test --admin')
            ->expectsQuestion('Nama', 'Pengelola')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'uji-sandi-yang-unik')
            ->expectsQuestion('Ulangi kata sandi', 'uji-sandi-yang-unik')
            ->assertSuccessful();

        $admin = User::where('username', 'pengelola')->sole();
        $this->assertTrue(Hash::check('uji-sandi-yang-unik', $admin->password));
        $this->post('/proses_login', [
            'username' => $admin->username,
            'password' => 'uji-sandi-yang-unik',
        ])->assertRedirect(route('admin'));
        $this->get('/admin')->assertOk();
    }
}
