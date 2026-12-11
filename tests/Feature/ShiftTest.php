<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_user_can_create_edit_and_delete_shifts(): void
    {
        $this->signInAsSuperUser();

        $response = $this->get(route('shifts.index'));
        $response
            ->assertOk()
            ->assertSee('Tambah Shift')
            ->assertSee('modal fade', false);

        $this->post(route('shifts.store'), [
            'shift_code' => 'SORE',
            'shift_name' => 'Shift Sore',
            'start_time' => '13:00',
            'end_time' => '20:00',
            'description' => 'Pelayanan sore',
        ])->assertRedirect(route('shifts.index'));

        $shiftId = DB::table('shifts')->where('shift_code', 'SORE')->value('shift_id');
        $this->assertDatabaseHas('shifts', [
            'shift_id' => $shiftId,
            'start_time' => '13:00:00',
            'end_time' => '20:00:00',
            'is_day_off' => false,
        ]);

        $this->put(route('shifts.update', $shiftId), [
            'shift_code' => 'SORE',
            'shift_name' => 'Sore diperbarui',
            'start_time' => '14:00',
            'end_time' => '21:00',
            'description' => '',
        ])->assertRedirect(route('shifts.index'));
        $this->assertDatabaseHas('shifts', [
            'shift_id' => $shiftId,
            'shift_name' => 'Sore diperbarui',
            'start_time' => '14:00:00',
        ]);

        $this->delete(route('shifts.destroy', $shiftId))->assertRedirect(route('shifts.index'));
        $this->assertDatabaseMissing('shifts', ['shift_id' => $shiftId]);
    }

    public function test_day_off_shifts_do_not_require_or_store_working_hours(): void
    {
        $this->signInAsSuperUser();

        $this->post(route('shifts.store'), [
            'shift_code' => 'CUTI',
            'shift_name' => 'Libur khusus',
            'is_day_off' => '1',
        ])->assertRedirect(route('shifts.index'));

        $this->assertDatabaseHas('shifts', [
            'shift_code' => 'CUTI',
            'is_day_off' => true,
            'start_time' => null,
            'end_time' => null,
        ]);
    }

    public function test_working_shifts_require_times_and_shift_codes_must_be_unique(): void
    {
        $this->signInAsSuperUser();

        $this->from(route('shifts.index'))->post(route('shifts.store'), [
            'shift_code' => 'PAGI',
            'shift_name' => 'Shift Pagi Baru',
        ])->assertRedirect(route('shifts.index'))
            ->assertSessionHasErrors(['shift_code', 'start_time', 'end_time']);
    }

    public function test_only_super_users_can_manage_shifts(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'administrator']));

        $this->get(route('shifts.index'))->assertForbidden();
    }
}
