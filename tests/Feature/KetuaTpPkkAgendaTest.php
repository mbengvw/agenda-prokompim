<?php

use App\Models\Activity;
use App\Models\ActivityDisposition;
use App\Models\Leader;
use App\Models\User;
use App\QueryServices\ActivityQueryService;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->bupati = Leader::create([
        'name' => 'Bupati Test',
        'position' => 'bupati',
        'hierarchy_level' => 1,
        'is_active' => true,
    ]);

    $this->wabup = Leader::create([
        'name' => 'Wabup Test',
        'position' => 'wakil bupati',
        'hierarchy_level' => 2,
        'is_active' => true,
    ]);

    $this->sekda = Leader::create([
        'name' => 'Sekda Test',
        'position' => 'sekda',
        'hierarchy_level' => 3,
        'is_active' => true,
    ]);

    $this->tpPkk = Leader::create([
        'name' => 'Ketua TP PKK Test',
        'position' => 'ketua tp pkk',
        'hierarchy_level' => 4,
        'is_active' => true,
    ]);
});

test('ketua tp pkk has the correct titles and counts as a main leader', function () {
    expect($this->tpPkk->displayTitle())->toBe('Ketua TP PKK')
        ->and($this->tpPkk->agendaTitle())->toBe('Ketua TP PKK')
        ->and($this->tpPkk->isMainLeader())->toBeTrue();
});

test('ketua tp pkk appears on the leader selection page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('activities.index'))
        ->assertOk()
        ->assertSee('Ketua TP PKK')
        ->assertSee('leader=ketua%20tp%20pkk', false);
});

test('ketua tp pkk can be selected as the main leader when creating an agenda', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('activities.create'))
        ->assertOk()
        ->assertSee($this->tpPkk->name);
});

test('leader specific user sees their leader card without the switch link', function () {
    $user = User::factory()->create(['leader_id' => $this->tpPkk->id]);

    $this->actingAs($user)
        ->get(route('activities.index'))
        ->assertOk()
        ->assertSee('Ketua TP PKK')
        ->assertDontSee('Ganti Pimpinan');
});

test('leader specific user sees their leader photo when available', function () {
    $user = User::factory()->create(['leader_id' => $this->bupati->id]);

    $this->actingAs($user)
        ->get(route('activities.index'))
        ->assertOk()
        ->assertSee('images/bupati.jpeg')
        ->assertSee('Bupati')
        ->assertDontSee('Ganti Pimpinan');
});

test('admin still sees the leader switch link and photo', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('activities.index', ['leader' => 'bupati']))
        ->assertOk()
        ->assertSee('images/bupati.jpeg')
        ->assertSee('Ganti Pimpinan');
});

test('ketua tp pkk appears in the timeline alongside other main leaders', function () {
    $date = '2026-11-10';

    foreach ([$this->bupati, $this->wabup, $this->sekda, $this->tpPkk] as $index => $leader) {
        Activity::create([
            'title' => 'Kegiatan '.$leader->name,
            'activity_date' => $date,
            'start_time' => sprintf('%02d:00', 8 + $index),
            'end_time' => sprintf('%02d:00', 9 + $index),
            'leader_id' => $leader->id,
            'original_leader_id' => $leader->id,
            'status' => 'approved',
        ]);
    }

    $timeline = app(ActivityQueryService::class)->getTimelineData($date);

    $positions = collect($timeline['data'])->pluck('leader.position')->all();

    expect($positions)->toContain('bupati', 'wakil bupati', 'sekda', 'ketua tp pkk');
});

test('ajudan ketua tp pkk creates an agenda for their leader and auto confirms attendance', function () {
    Role::firstOrCreate(['name' => 'ajudan_tp_pkk']);

    $user = User::factory()->create(['leader_id' => $this->tpPkk->id]);
    $user->assignRole('ajudan_tp_pkk');

    $this->actingAs($user)
        ->post(route('activities.store'), [
            'title' => 'Rapat PKK',
            'activity_date' => '2026-11-11',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'leader_id' => $this->bupati->id,
        ])
        ->assertSessionHasNoErrors();

    $activity = Activity::where('title', 'Rapat PKK')->firstOrFail();

    expect($activity->leader_id)->toBe($this->tpPkk->id)
        ->and($activity->original_leader_id)->toBe($this->tpPkk->id)
        ->and($activity->status)->toBe('submitted');

    expect(ActivityDisposition::where('activity_id', $activity->id)
        ->where('from_leader_id', $this->tpPkk->id)
        ->where('status', 'hadir')
        ->exists())->toBeTrue();
});

test('ajudan ketua tp pkk cannot delete an agenda belonging to another leader', function () {
    Role::firstOrCreate(['name' => 'ajudan_tp_pkk']);

    $user = User::factory()->create(['leader_id' => $this->tpPkk->id]);
    $user->assignRole('ajudan_tp_pkk');

    $activity = Activity::create([
        'title' => 'Agenda Bupati',
        'activity_date' => '2026-11-12',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'leader_id' => $this->bupati->id,
        'original_leader_id' => $this->bupati->id,
        'status' => 'approved',
    ]);

    $this->actingAs($user)
        ->delete(route('activities.destroy', $activity))
        ->assertForbidden();

    expect(Activity::find($activity->id))->not->toBeNull();
});

test('ajudan ketua tp pkk can delete their own leader agenda', function () {
    Role::firstOrCreate(['name' => 'ajudan_tp_pkk']);

    $user = User::factory()->create(['leader_id' => $this->tpPkk->id]);
    $user->assignRole('ajudan_tp_pkk');

    $activity = Activity::create([
        'title' => 'Agenda TP PKK',
        'activity_date' => '2026-11-12',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'leader_id' => $this->tpPkk->id,
        'original_leader_id' => $this->tpPkk->id,
        'status' => 'approved',
    ]);

    $this->actingAs($user)
        ->delete(route('activities.destroy', $activity))
        ->assertRedirect(route('activities.index'));

    expect(Activity::find($activity->id))->toBeNull();
});

test('ajudan ketua tp pkk cannot confirm attendance for another leader', function () {
    Role::firstOrCreate(['name' => 'ajudan_tp_pkk']);

    $user = User::factory()->create(['leader_id' => $this->tpPkk->id]);
    $user->assignRole('ajudan_tp_pkk');

    $activity = Activity::create([
        'title' => 'Agenda Bupati',
        'activity_date' => '2026-11-12',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'leader_id' => $this->bupati->id,
        'original_leader_id' => $this->bupati->id,
        'status' => 'approved',
    ]);

    $this->actingAs($user)
        ->post(route('activities.disposition', $activity), [
            'status' => 'hadir',
            'from_leader_id' => $this->bupati->id,
        ])
        ->assertForbidden();
});

test('whatsapp export uses the ketua tp pkk title', function () {
    Activity::create([
        'title' => 'Rapat PKK',
        'activity_date' => '2026-11-13',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'leader_id' => $this->tpPkk->id,
        'original_leader_id' => $this->tpPkk->id,
        'status' => 'approved',
    ]);

    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson(route('activities.export-whatsapp', [
        'leader_id' => $this->tpPkk->id,
        'date' => '2026-11-13',
    ]));

    $response->assertOk();

    expect($response->json('text'))
        ->toContain('AGENDA KEGIATAN KETUA TP PKK')
        ->toContain('Tim Sekpri Ketua TP PKK');
});
