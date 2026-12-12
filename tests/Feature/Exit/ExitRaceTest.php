<?php

namespace Tests\Feature\Exit;

use App\Models\StockReservation;
use App\Models\User;
use App\Models\WorkOrderPart;
use App\Warehouse\Exit\RequestService;
use App\Warehouse\Quantity;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Tests\Clients\Builds;
use Tests\TestCase;
use Tests\Warehouse\Builds as WarehouseBuilds;

/**
 * B-EXIT-4: two answers racing for one place's free quantity — two real processes, each in its own transaction, released at
 * the same moment: one reserves, the other is refused on its field; never more held than lies there. The records are
 * committed (a second process cannot see a test's open transaction), so the test empties every table after itself.
 */
#[RequiresPhpExtension('pcntl')]
#[RequiresPhpExtension('posix')]
final class ExitRaceTest extends TestCase
{
    use Builds, ExitBuilds, WarehouseBuilds;

    protected function setUp(): void
    {
        parent::setUp();
        if (! RefreshDatabaseState::$migrated) {
            $this->artisan('migrate:fresh');
            RefreshDatabaseState::$migrated = true;
        }
    }

    protected function tearDown(): void
    {
        // the blocker let go first (a failure before its commit would leave the TRUNCATE waiting on it forever)
        if (config('database.connections.blocker') !== null) {
            $blocker = DB::connection('blocker');
            if ($blocker->transactionLevel() > 0) {
                $blocker->rollBack();
            }
            $blocker->disconnect();
        }
        // back to the migrated, empty database every other test expects
        DB::reconnect();
        $tables = DB::table('information_schema.tables')->where('table_schema', 'public')->where('table_name', '<>', 'migrations')->pluck('table_name');
        DB::statement('TRUNCATE '.$tables->map(fn ($t) => '"'.$t.'"')->implode(', ').' RESTART IDENTITY CASCADE');
        parent::tearDown();
    }

    public function test_two_answers_racing_for_one_place_never_reserve_more_than_lies_there(): void
    {
        $by = User::factory()->admin()->create();
        $this->actingAs($by);
        $pad = $this->part(['name_hy' => 'Կոճղակ']);
        $stock = $this->lay($pad, $this->aCell(), '3');
        $first = $this->request($this->workOrder(), $pad, '2');
        $second = $this->request($this->workOrder($this->car($this->client('Աննա', '093 00 00 00'), ['plate' => '01 AA 001'])), $pad, '2');

        // a third connection holds the place's row, so both answers reach its lock and wait there together
        config(['database.connections.blocker' => config('database.connections.pgsql')]);
        $blocker = DB::connection('blocker');
        $blocker->beginTransaction();
        $blocker->select('select id from stock where id = ? for update', [$stock->id]);
        DB::disconnect(); // the children open their own connections; the parent's socket is never shared

        $dir = sys_get_temp_dir().'/as021-race-'.getmypid();
        @mkdir($dir);
        $pids = [];
        foreach ([$first, $second] as $line) {
            $pid = pcntl_fork();
            if ($pid === -1) {
                $this->fail('pcntl_fork failed');
            }
            if ($pid === 0) {
                $this->child($line, $stock->id, $by, "{$dir}/{$line->id}");
            }
            $pids[] = $pid;
        }

        // both wait on the row lock, then the place is let go
        $waiting = 0;
        for ($i = 0; $i < 200 && $waiting < 2; $i++) {
            usleep(25_000);
            $waiting = (int) $blocker->selectOne("select count(*) as n from pg_stat_activity where datname = current_database() and wait_event_type = 'Lock'")->n;
        }
        $blocker->commit();
        foreach ($pids as $pid) {
            pcntl_waitpid($pid, $status);
        }
        $results = [file_get_contents("{$dir}/{$first->id}"), file_get_contents("{$dir}/{$second->id}")];
        array_map('unlink', glob("{$dir}/*"));
        rmdir($dir);

        $this->assertSame(2, $waiting, 'both answers waited on the place together');
        sort($results);
        $this->assertSame(['ok', 'refused: picks.0.quantity: A-01-01-ում ազատ է միայն 1 հատ։'], $results);
        DB::reconnect();
        $this->assertSame(2000, Quantity::toMilli((string) StockReservation::query()->sum('quantity')));
        $this->assertSame(1, WorkOrderPart::query()->where('status', WorkOrderPart::ANSWERED)->count());
        $this->assertSame('3', $this->qty($stock));
    }

    /** The child process: one answer in its own connection, its outcome written down, then gone without any clean-up of the parent's. */
    private function child(WorkOrderPart $line, int $stockId, User $by, string $out): never
    {
        DB::purge('pgsql');
        try {
            app(RequestService::class)->answer(WorkOrderPart::query()->findOrFail($line->id), [['stock_id' => $stockId, 'quantity' => 2000]], $by);
            file_put_contents($out, 'ok');
        } catch (ValidationException $e) {
            $field = array_key_first($e->errors());
            file_put_contents($out, "refused: {$field}: ".$e->errors()[$field][0]);
        } catch (\Throwable $e) {
            file_put_contents($out, 'error: '.$e->getMessage());
        }
        posix_kill(posix_getpid(), SIGKILL);
        exit(1);
    }
}
