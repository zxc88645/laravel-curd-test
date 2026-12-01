<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TelescopeDisabledTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_works_without_telescope_recording(): void
    {
        $this->assertFalse(config('telescope.enabled'));

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk();

        if (Schema::hasTable('telescope_entries')) {
            $this->assertSame(0, DB::table('telescope_entries')->count());
        }
    }
}
