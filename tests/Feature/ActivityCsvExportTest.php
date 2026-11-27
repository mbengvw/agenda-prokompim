<?php

use App\Models\Activity;
use App\Models\Leader;
use App\Models\User;

/**
 * @return array<int, array<int, string>>
 */
function parseGoogleCalendarCsv(string $content): array
{
    $handle = fopen('php://temp', 'r+');
    fwrite($handle, $content);
    rewind($handle);

    $rows = [];

    while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
        $rows[] = $row;
    }

    fclose($handle);

    return $rows;
}

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->bupati = Leader::create([
        'name' => 'Bupati Test',
        'position' => 'bupati',
        'hierarchy_level' => 1,
        'is_active' => true,
    ]);
});

test('csv export contains google calendar headers and formatted event', function () {
    Activity::create([
        'title' => 'Rapat Koordinasi',
        'activity_date' => '2026-10-27',
        'start_time' => '09:00',
        'end_time' => '10:30',
        'leader_id' => $this->bupati->id,
        'status' => 'approved',
        'location_text' => 'Aula Kantor Bupati',
        'organizer_text' => 'Bagian Umum',
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('activities.export-csv', [
            'leader_id' => $this->bupati->id,
            'date' => '2026-10-27',
            'period' => 'harian',
        ]))
        ->assertOk()
        ->assertDownload('Agenda_Google_Calendar_Bupati_Test_harian_2026-10-27.csv');

    $rows = parseGoogleCalendarCsv($response->streamedContent());

    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toBe([
            'Subject',
            'Start Date',
            'Start Time',
            'End Date',
            'End Time',
            'All Day Event',
            'Description',
            'Location',
            'Private',
        ])
        ->and($rows[1][0])->toBe('Rapat Koordinasi')
        ->and($rows[1][1])->toBe('10/27/2026')
        ->and($rows[1][2])->toBe('9:00 AM')
        ->and($rows[1][3])->toBe('10/27/2026')
        ->and($rows[1][4])->toBe('10:30 AM')
        ->and($rows[1][5])->toBe('False')
        ->and($rows[1][6])->toContain('Pimpinan: bupati')
        ->and($rows[1][6])->toContain('Penyelenggara: Bagian Umum')
        ->and($rows[1][7])->toBe('Aula Kantor Bupati')
        ->and($rows[1][8])->toBe('False');
});

test('tentative agenda is exported as all day event', function () {
    Activity::create([
        'title' => 'Agenda Tentatif',
        'activity_date' => '2026-10-28',
        'start_time' => null,
        'is_tentative' => true,
        'leader_id' => $this->bupati->id,
        'status' => 'approved',
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('activities.export-csv', [
            'leader_id' => $this->bupati->id,
            'date' => '2026-10-28',
            'period' => 'harian',
        ]))
        ->assertOk();

    $rows = parseGoogleCalendarCsv($response->streamedContent());

    expect($rows[1][0])->toBe('Agenda Tentatif')
        ->and($rows[1][1])->toBe('10/28/2026')
        ->and($rows[1][2])->toBe('')
        ->and($rows[1][3])->toBe('10/28/2026')
        ->and($rows[1][4])->toBe('')
        ->and($rows[1][5])->toBe('True')
        ->and($rows[1][6])->toContain('Waktu: Tentatif');
});

test('csv export only includes the selected leader and period', function () {
    $wabup = Leader::create([
        'name' => 'Wabup Test',
        'position' => 'wakil bupati',
        'hierarchy_level' => 2,
        'is_active' => true,
    ]);

    Activity::create([
        'title' => 'Agenda Bupati Oktober',
        'activity_date' => '2026-10-27',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'leader_id' => $this->bupati->id,
        'status' => 'approved',
    ]);

    Activity::create([
        'title' => 'Agenda Bupati November',
        'activity_date' => '2026-11-10',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'leader_id' => $this->bupati->id,
        'status' => 'approved',
    ]);

    Activity::create([
        'title' => 'Agenda Wabup',
        'activity_date' => '2026-10-27',
        'start_time' => '13:00',
        'end_time' => '14:00',
        'leader_id' => $wabup->id,
        'status' => 'approved',
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('activities.export-csv', [
            'leader_id' => $this->bupati->id,
            'date' => '2026-10-27',
            'period' => 'bulanan',
        ]))
        ->assertOk();

    $rows = parseGoogleCalendarCsv($response->streamedContent());

    expect($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('Agenda Bupati Oktober');
});

test('csv export rejects reversed date range', function () {
    $this->actingAs($this->user)
        ->from(route('activities.index'))
        ->get(route('activities.export-csv', [
            'leader_id' => $this->bupati->id,
            'date' => '2026-10-27',
            'period' => 'rentang',
            'start_date' => '2026-10-15',
            'end_date' => '2026-10-01',
        ]))
        ->assertRedirect(route('activities.index'))
        ->assertSessionHas('error', 'Tanggal akhir harus sama atau setelah tanggal mulai.');
});

test('csv export requires a selected leader', function () {
    $this->actingAs($this->user)
        ->from(route('activities.index'))
        ->get(route('activities.export-csv', ['date' => '2026-10-27']))
        ->assertRedirect(route('activities.index'))
        ->assertSessionHasErrors();
});
