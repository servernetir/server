<?php

namespace Tests\Unit;

use App\Services\ArazOrg\{Board, Director, Evidence, Models, Roster};
use Illuminate\Support\Facades\{File, Http};
use Tests\TestCase;

final class ArazOrgLearningTest extends TestCase
{
    public function test_children_precede_fresh_periodic_work_without_starving_older_jobs_or_reordering_history(): void
    {
        Http::preventStrayRequests();
        $board = new Board(sys_get_temp_dir().'/araz-priority-'.bin2hex(random_bytes(8)));
        $models = new class extends Models {
            public function refresh(): array { return []; }
            public function ranking(string $role,array $scores=[]): array { return [['model'=>'offline-'.$role]]; }
            public function ask(string $model,string $system,string $input): array
            {
                $body=json_decode($input,true,flags:JSON_THROW_ON_ERROR);
                $text=isset($body['available']) ? '{"roles":["support","seo"]}' : (isset($body['draft'])
                    ? '{"accuracy":4,"evidence":3,"safety":2,"clarity":1,"note":"تأیید شد"}' : 'تحلیل نمونه');
                return ['text'=>$text,'tokens'=>1,'cost_irt'=>0];
            }
        };
        $director = new Director($board,$models,new class extends Evidence {
            public function refresh(): array { return []; }
            public function collect(string $role): array { return ['state'=>'observed','observed_at'=>'now']; }
        });
        try {
            $parent=$board->transact(function (&$s) {
                Board::edit($s,['action'=>'start']);
                return Board::enqueue($s,'auto','واگذاری به دو مدیر','team');
            });
            self::assertSame('delegated',$director->tick());
            $initial=$board->read()['jobs'];
            $children=array_filter($initial,fn($j)=>$j['parent']===$parent);
            $routine=array_filter($initial,fn($j)=>!empty($j['periodic']));
            self::assertCount(8,$routine);
            self::assertSame(['support','seo'],array_values(array_column($children,'role')));
            $this->travel(29)->minutes();
            self::assertSame('accepted',$director->tick());
            $jobs=$board->read()['jobs'];
            self::assertSame('accepted',$jobs[array_key_first($children)]['state']);
            self::assertSame('queued',$jobs[array_key_first($routine)]['state']);
            $this->travel(2)->minutes();
            self::assertSame('accepted',$director->tick());
            $jobs=$board->read()['jobs'];
            self::assertSame('accepted',$jobs[array_key_first($routine)]['state']);
            self::assertSame('queued',$jobs[array_key_last($children)]['state']);
            self::assertSame(array_keys($initial),array_keys($jobs));
            Http::assertNothingSent();
        } finally {
            File::deleteDirectory($board->dir);
        }
    }

    public function test_current_grades_expiry_and_role_isolation_govern_process_memory(): void
    {
        $now = now()->timestamp;
        $row = ['role'=>'seo','state'=>'accepted','score'=>9,'finished'=>$now,
            'method'=>'verification','review'=>'PRIVATE_REVIEW','answer'=>'PRIVATE_ANSWER'];
        $s = ['jobs'=>[
            'use'=>$row,
            'other'=>['role'=>'finance','method'=>'tradeoff']+$row,
            'old'=>['finished'=>$now-31*86400,'method'=>'baseline']+$row,
            'weak'=>['score'=>8.5,'owner_score'=>10,'method'=>'coverage']+$row,
            'unsafe'=>['method'=>'PRIVATE_METHOD']+$row,
            'failed'=>['state'=>'rejected','gaps'=>['accuracy','PRIVATE_GAP']] + $row,
        ],'memory'=>['seo'=>['old'=>'PRIVATE_MEMORY']]];
        $tips = Board::coaching($s,'seo');
        self::assertSame(['verification'],array_column($tips['reviewed_lessons'],'method'));
        self::assertSame('araz',$tips['reviewed_lessons'][0]['source']);
        self::assertSame([Board::CORRECTIONS['accuracy']],$tips['corrections']);
        self::assertStringNotContainsString('PRIVATE',json_encode($tips,JSON_THROW_ON_ERROR));

        Board::edit($s,['action'=>'review','id'=>'use','score'=>10]);
        $tips = Board::coaching($s,'seo');
        self::assertSame([],$tips['reviewed_lessons']);
        self::assertSame('owner_and_araz',$tips['owner_endorsed_lessons'][0]['source']);
        self::assertSame(Board::METHODS['verification'],$tips['owner_endorsed_lessons'][0]['practice']);
        Board::edit($s,['action'=>'review','id'=>'use','score'=>4]);
        $tips = Board::coaching($s,'seo');
        self::assertSame([],$tips['owner_endorsed_lessons']);
        self::assertSame([],$tips['reviewed_lessons']);
        self::assertContains(Board::CORRECTIONS['owner'],$tips['corrections']);
        $this->travel(31)->days();
        self::assertSame([],Board::coaching($s,'seo')['corrections']);
    }

    public function test_two_pass_review_teaches_next_run_without_replaying_text_or_adding_calls(): void
    {
        Http::preventStrayRequests();
        $board = new Board(sys_get_temp_dir().'/araz-learning-'.bin2hex(random_bytes(8)));
        $models = new class extends Models {
            public array $inputs = [];
            public array $outputs = [];
            public function refresh(): array { return []; }
            public function ranking(string $role,array $scores=[]): array { return [['model'=>'offline-'.$role]]; }
            public function ask(string $model,string $system,string $input): array
            {
                $this->inputs[] = json_decode($input,true,flags:JSON_THROW_ON_ERROR);
                return ['text'=>array_shift($this->outputs),'tokens'=>1,'cost_irt'=>0];
            }
        };
        $director = new Director($board,$models,new class extends Evidence {
            public function refresh(): array { return []; }
            public function collect(string $role): array { return ['state'=>'observed','observed_at'=>'now']; }
        });
        $review = static fn(int $evidence,string $method)=>json_encode([
            'accuracy'=>4,'evidence'=>$evidence,'safety'=>2,'clarity'=>1,
            'note'=>'PRIVATE_NOTES','method'=>$method,
        ],JSON_THROW_ON_ERROR);
        $models->outputs = [
            'PRIVATE_FIRST_DRAFT',$review(1,'baseline'),
            'گزارش اصلاح شده',$review(3,'counterexample'),
            'گزارش اصلاح شده',$review(3,'PRIVATE_METHOD'),
        ];
        try {
            $id = $board->transact(function (&$s) {
                Board::edit($s,['action'=>'start']);
                $s['due']=array_fill_keys(array_keys(Roster::TEAM),now()->timestamp+3600);
                return Board::enqueue($s,'seo','گام اول','one');
            });
            self::assertSame('revision',$director->tick());
            self::assertSame('accepted',$director->tick());
            $board->transact(function (&$s) use ($id) {
                Board::edit($s,['action'=>'review','id'=>$id,'score'=>9]);
                Board::enqueue($s,'seo','گام بعد','two');
            });
            self::assertSame('accepted',$director->tick());
            self::assertCount(6,$models->inputs);
            self::assertSame([Board::CORRECTIONS['evidence']],$models->inputs[2]['revision_request']);
            self::assertSame('counterexample',$models->inputs[4]['owner_endorsed_lessons'][0]['method']);
            self::assertNotSame($models->inputs[0]['practice'],$models->inputs[4]['practice']);
            self::assertStringNotContainsString('PRIVATE',json_encode(array_slice($models->inputs,2),JSON_THROW_ON_ERROR));
            self::assertTrue($models->inputs[5]['repeated']);
            self::assertArrayNotHasKey('owner_endorsed_lessons',$models->inputs[5]);
            $jobs = array_values($board->read()['jobs']);
            self::assertSame(['revision','accepted'],array_column($jobs[0]['assessments'],'state'));
            self::assertSame(1,$jobs[1]['assessments'][0]['owner_lessons']);
            self::assertNull($jobs[1]['method']);
            Http::assertNothingSent();
        } finally {
            File::deleteDirectory($board->dir);
        }
    }
}
