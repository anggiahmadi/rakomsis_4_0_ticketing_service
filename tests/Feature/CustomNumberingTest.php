<?php

namespace Tests\Feature;

use App\Http\Controllers\Controller;
use App\Models\Ticketing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomNumberingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        (require database_path('migrations/0001_01_01_000001_create_cache_table.php'))->up();
        (require database_path('migrations/0001_01_01_000003_create_problems_table.php'))->up();
        (require database_path('migrations/0001_01_01_000004_create_ticketings_table.php'))->up();

        $this->travelTo(now()->setDate(2026, 6, 1));
        DB::table('custom_code_generators')->insert([
            'tenant_id' => 1,
            'table_name' => 'ticketings',
            'type' => 'ticketing',
            'code_format' => '#prefix - #year - #location_code - #seq_rep_in_year_with_4_digits',
            'numbering_format' => json_encode([['name' => 'checking_location', 'value' => true]]),
        ]);
    }

    private function context(int $location): Request
    {
        return new Request(['tenant_id' => 1, 'location_id' => $location, 'location_code' => 'L'.$location, 'subject' => 'x', 'desc' => 'y']);
    }

    private function create(Request $request): Ticketing
    {
        return Controller::createWithGeneratedCode(Ticketing::class, array_diff_key($request->all(), ['location_code' => 1]) + ['code' => 'client-code'], 'TCK', $request);
    }

    public function test_preview_does_not_consume_seed_and_saves_advance_it(): void
    {
        DB::table('custom_last_numbers')->insert([
            'tenant_id' => 1, 'location_id' => 1, 'table_name' => 'ticketings',
            'year' => 2026, 'last_number' => 100, 'type' => 'ticketing',
        ]);
        $request = $this->context(1);

        $this->assertSame('TCK-2026-L1-0101', Controller::getMasterCode('ticketings', 'TCK', 1, $request));
        $this->assertSame('TCK-2026-L1-0101', Controller::getMasterCode('ticketings', 'TCK', 1, $request));
        $this->assertSame('TCK-2026-L1-0101', $this->create($request)->code);
        $this->assertSame('TCK-2026-L1-0102', $this->create($request)->code);
        $this->assertDatabaseHas('custom_last_numbers', ['location_id' => 1, 'last_number' => 102]);
    }

    public function test_counters_are_isolated_per_location_and_year(): void
    {
        $this->assertSame('TCK-2026-L1-0001', $this->create($this->context(1))->code);
        $this->assertSame('TCK-2026-L2-0001', $this->create($this->context(2))->code);
        $this->assertSame('TCK-2026-L1-0002', $this->create($this->context(1))->code);

        $this->travelTo(now()->setDate(2027, 1, 2));
        $this->assertSame('TCK-2027-L1-0001', $this->create($this->context(1))->code);
    }

    public function test_existing_codes_bootstrap_the_counter_and_collisions_are_skipped(): void
    {
        Ticketing::create(['tenant_id' => 1, 'location_id' => 1, 'code' => 'TCK-2026-L1-0007', 'subject' => 'old', 'desc' => 'old']);

        $this->assertSame('TCK-2026-L1-0008', $this->create($this->context(1))->code);
    }

    public function test_missing_location_is_rejected_and_nothing_is_saved(): void
    {
        $request = new Request(['tenant_id' => 1, 'subject' => 'x', 'desc' => 'y']);

        try {
            $this->create($request);
            $this->fail('Expected a validation error.');
        } catch (ValidationException) {
            $this->assertSame(0, DB::table('ticketings')->count());
            $this->assertSame(0, DB::table('custom_last_numbers')->count());
        }
    }

    public function test_tables_without_generator_keep_client_code(): void
    {
        $request = new Request(['tenant_id' => 2, 'subject' => 'x', 'desc' => 'y']);
        $problem = Controller::createWithGeneratedCode(Ticketing::class, $request->all() + ['code' => 'MINE'], 'TCK', $request);

        $this->assertSame('MINE', $problem->code);
    }
}
