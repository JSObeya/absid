<?php

// Standalone integration test. Run only on a newly migrated, isolated acceptance schema.
use App\Models\Application;
use App\Models\User;
use App\Services\Membership\RegistrationCompletionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!$app->environment('testing') || !preg_match('/^absid_accept_[a-z0-9]+_testing$/D',DB::connection()->getDatabaseName())
    || !in_array(config('database.connections.mysql.host'),['127.0.0.1','localhost'],true)
    || DB::connection()->getDriverName()!=='mysql') {
    throw new RuntimeException('Use a disposable local MySQL acceptance database.');
}
Notification::fake();
Storage::persistentFake('private',['root'=>storage_path('framework/testing/concurrency')]);
if (isset($argv[1])) {
    $application=Application::where('is_demo',true)->where('reference',$argv[1])->firstOrFail();
    while(microtime(true)<(float)$argv[2]) usleep(10000);
    $member=app(RegistrationCompletionService::class)->completeRegistration($application);
    echo $member->id.' '.$member->registration_number;
    exit;
}
if (DB::table('users')->exists()) throw new RuntimeException('Start with a new, empty schema.');
(new Database\Seeders\ProductionSeeder)->run();
$category=DB::table('membership_categories')->where('code','PRO')->first();
$fee=DB::table('membership_fee_schedules')->where('membership_category_id',$category->id)->first();
if ($fee->registration_fee_kobo!=1000000) throw new RuntimeException('Unexpected registration schedule.');
$jobs=[];
foreach (range(1,3) as $i) {
    $ref='RACE-'.bin2hex(random_bytes(6));
    $user=User::factory()->create(['email'=>$ref.'@example.invalid']);
    $id=DB::table('applications')->insertGetId(['user_id'=>$user->id,'reference'=>$ref,'membership_category_id'=>$category->id,
        'fee_schedule_id'=>$fee->id,'status'=>'awaiting_registration_fee','is_demo'=>true,'approved_at'=>now()]);
    $base=['user_id'=>$user->id,'amount_kobo'=>$fee->registration_fee_kobo,'paid_at'=>now()];
    $invoice=DB::table('invoices')->insertGetId($base+['application_id'=>$id,'invoice_number'=>$ref,
        'description'=>'Test fixture','invoice_type'=>'registration_fee','status'=>'paid']);
    DB::table('payments')->insert($base+['reference'=>$ref,'invoice_id'=>$invoice,'status'=>'verified','provider'=>'manual','verified_at'=>now()]);
    $jobs[$id]=$ref;
}
$start=microtime(true)+8;
foreach ($jobs as $id=>$ref) {
    foreach ([0,1] as $n) {
        $worker=new Process([PHP_BINARY,__FILE__,$ref,(string)$start]);
        $worker->start();
        $workers[$id][]=$worker;
    }
}
foreach ($workers as $id=>$group) {
    $answers=[];
    foreach ($group as $worker) {
        if ($worker->wait()!==0) throw new RuntimeException($worker->getErrorOutput().$worker->getOutput());
        $answers[]=trim($worker->getOutput());
    }
    if (!$answers[0] || $answers[0]!==$answers[1] || DB::table('members')->where('application_id',$id)->count()!==1) {
        throw new RuntimeException('Concurrent completion was inconsistent.');
    }
}
if (DB::table('members')->distinct()->count('registration_number')!==3) throw new RuntimeException('Duplicate numbers.');
echo "Six workers, three synthetic verified applications, three distinct member numbers and identical retry results.\n";
