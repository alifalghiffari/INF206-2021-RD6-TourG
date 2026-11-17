<?php

namespace Tests\Feature;

use App\Models\CourtSession;
use App\Models\GameInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TourGPlanningTest extends TestCase
{
    use RefreshDatabase;

    public function test_matching_votes_lock_the_second_time_and_only_the_sender_can_move_the_venue(): void
    {
        [$sender, $recipient, $outsider] = User::factory()->count(3)->create()->all();
        $alternate = now()->addDays(2)->startOfHour();
        $details = [
            'sport' => 'Tennis',
            'username' => $recipient->username,
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'alternate_at' => $alternate->format('Y-m-d\TH:i'),
            'location' => 'Lapangan Pango',
            'backup_location' => 'Arena Indoor',
        ];
        $this->actingAs($sender)->post(route('permainan.store'), $details);
        $invitation = GameInvitation::sole();
        $show = route('ajakan.show', $invitation);
        $vote = route('ajakan.vote', $invitation);
        $move = route('ajakan.backup', $invitation);

        $this->actingAs($outsider)->get($show)->assertForbidden();
        $this->post($vote, ['choice' => 'primary'])->assertForbidden();
        $this->actingAs($recipient)->get($show)->assertOk()->assertSee('Pilih jam main')->assertSee('Arena Indoor');
        $this->post(route('pemberitahuan.respond', $invitation), ['response' => 'accepted'])->assertRedirect($show);
        $this->post($vote, ['choice' => 'alternate'])->assertSessionHas('status', 'Pilihan jam tersimpan.');
        $this->get($show)->assertSee('Pilihan kalian berbeda');
        $this->actingAs($sender)->post($move)->assertConflict();
        $this->post($vote, ['choice' => 'alternate'])->assertSessionHas('status', 'Jadwal terkunci.');
        $this->get(route('ajakan.show', [$invitation, 'cadangan' => 1]))->assertOk()->assertSee('Aktifkan Rencana B?');
        $this->actingAs($recipient)->post($move)->assertForbidden();
        $this->actingAs($sender)->post($move)->assertSessionHas('status');
        $this->post($move)->assertConflict();
        $this->actingAs($recipient)->get(route('aktivitas'))->assertSee('Arena Indoor')->assertSee('Rencana B aktif');
        $this->get(route('home'))->assertSee('Arena Indoor')->assertSee($alternate->format('H.i'));
        $this->assertTrue($invitation->fresh()->playAt()->equalTo($alternate));
        $this->from($show)->post($vote, ['choice' => 'primary'])->assertSessionHasErrors('choice');
    }

    public function test_open_slots_filter_by_sport_and_only_the_host_can_allocate_the_final_spot(): void
    {
        [$host, $first, $second] = User::factory()->count(3)->create()->all();
        $details = [
            'title' => 'Tennis sore', 'sport' => 'Tennis',
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'), 'location' => 'Lapangan Pango', 'spots' => 1,
        ];

        $this->actingAs($host)->post(route('lapangan.store'), $details);
        $court = CourtSession::sole();
        $show = route('lapangan.show', $court);
        $join = route('lapangan.join', $court);
        $this->get(route('lapangan', ['sport' => 'Tennis']))->assertOk()->assertSee('Tennis sore');
        $this->actingAs($first)->get(route('lapangan', ['sport' => 'Badminton']))->assertOk()->assertDontSee('Tennis sore');
        $this->actingAs($host)->post($join)->assertForbidden();
        $this->actingAs($first)->post($join)->assertRedirect();
        $this->get($show)->assertSee('Menunggu jawaban penyelenggara.');
        $this->delete($join)->assertRedirect();
        $this->assertDatabaseCount('court_requests', 0);
        $this->post($join)->assertRedirect();
        $this->post($join)->assertRedirect();
        $entry = $court->requests()->sole();
        $firstDecision = route('lapangan.decide', [$court, $entry]);

        $this->actingAs($second)->post($firstDecision, ['response' => 'accepted'])->assertForbidden();
        $this->post($join)->assertRedirect();
        $secondEntry = $court->requests()->where('user_id', $second->id)->sole();

        $this->actingAs($host)->post($firstDecision, ['response' => 'accepted'])->assertSessionHas('status');
        $this->post(route('lapangan.decide', [$court, $secondEntry]), ['response' => 'accepted'])->assertConflict();
        $this->assertSame('pending', $secondEntry->fresh()->status);
        $this->assertSame(0, $court->fresh()->remainingSpots());
        $this->actingAs($first)->get($show)->assertOk()->assertSee('Kamu diterima.');
        $this->delete($join)->assertRedirect();
        $this->assertSame('accepted', $entry->fresh()->status);
        $this->get(route('lapangan'))->assertOk()->assertDontSee('Tennis sore');
    }
}
