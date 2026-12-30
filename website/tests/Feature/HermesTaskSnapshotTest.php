<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Ticket;
use App\Services\Hermes\HermesOperations;
use App\Services\Hermes\HermesOperationsStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

final class SnapshotTaskPolicy
{
    public static function task(array &$state, string $key, array $update): void
    {
        $state['tasks'][$key] = $update + $state['tasks'][$key];
        $state['tasks'][$key]['revision']++;
    }
}

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class HermesTaskSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_projection_handles_large_histories_and_preserves_intervening_decisions(): void
    {
        require_once dirname(__DIR__, 3).'/infra/hermes/support-learning-20261028/HermesOperationsStore.php';
        class_alias(SnapshotTaskPolicy::class, 'App\Services\Hermes\HermesOperationsPolicy');
        $dir = storage_path('framework/testing/snapshot-'.getmypid());
        $store = new HermesOperationsStore($dir);
        $owner = ['user_id'=>'1', 'chat_id'=>'2'];
        try {
            $customer = Customer::create(['code'=>'SN-100207','email'=>'synthetic@example.test','password'=>'fixture','status'=>'active']);
            $rows = [];
            foreach (['open', 'answered', 'closed', 'held', 'open', 'open'] as $i => $status) {
                $ticket = Ticket::create(['customer_id'=>$customer->id, 'number'=>'TK-test-'.$i,
                    'subject'=>'sample', 'department'=>'technical', 'priority'=>'normal', 'status'=>$status]);
                $visible = $ticket->messages()->create(['author_role'=>'customer','author_name'=>'fixture','body'=>'visible','is_internal'=>false]);
                $ticket->messages()->create(['author_role'=>'staff','author_name'=>'test','body'=>'private','is_internal'=>true]);
                $rows['task'.$i] = ['ticket_id'=>$ticket->id, 'message_id'=>$i === 0 ? $visible->id : 0,
                    'status'=>'waiting_owner','revision'=>2,'history'=>[]];
            }
            $store->change($owner, static function (&$state) use ($rows): void {
                for ($i=0; $i<230; $i++) {
                    $state['tasks']['fixture'.$i] = $rows['task0'] + ['evidence'=>str_repeat('x', 16000)];
                }
                $state['tasks'] += $rows;
            });
            $kind = new \ReflectionClass(HermesOperations::class);
            $ops = $kind->newInstanceWithoutConstructor();
            $kind->getProperty('store')->setValue($ops, $store);
            $queries = 0;
            DB::listen(static function ($event) use (&$queries, $store, $owner): void {
                if (!str_contains($event->sql, 'visible_messages_max_id')) { return; }
                if (++$queries === 1) {
                    $store->change($owner, static function (&$s): void {
                        $s['tasks']['task5']['revision']++;
                        $s['tasks']['task5']['status'] = 'resolved';
                    });
                }
            });
            $kind->getMethod('refreshTasks')->invoke($ops, $owner);
            $tasks = $store->read($owner)['tasks'];
            $this->assertSame(1, $queries);
            $this->assertSame(236, count($tasks));
            $this->assertSame($rows['task0'], $tasks['task0']);
            $this->assertSame('waiting_customer', $tasks['task1']['status']);
            $this->assertSame('resolved', $tasks['task2']['status']);
            $this->assertSame('waiting_owner', $tasks['task3']['status']);
            $this->assertSame('investigating', $tasks['task4']['status']);
            $this->assertSame('resolved', $tasks['task5']['status']);
            $this->assertSame(3, $tasks['task5']['revision']);
            $this->assertSame(16000, strlen($tasks['fixture229']['evidence']));
        } finally {
            File::deleteDirectory($dir);
        }
    }
}
