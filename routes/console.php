<?php
use Illuminate\Support\Facades\{Artisan,Schedule};
use App\Models\{User,Destination,Publication};
use App\Services\PublishingService;
use Illuminate\Support\Facades\Hash;
Artisan::command('staff:create {role=owner}', function () {
    $role=$this->argument('role'); if (!in_array($role,['owner','editor'])) { $this->error('Role must be owner or editor.'); return 1; }
    $name=$this->ask('Name'); $email=$this->ask('Email'); $password=$this->secret('Password (at least 12 characters)');
    $v=validator(compact('name','email','password'),['name'=>'required|max:120','email'=>'required|email|unique:users','password'=>'required|min:12']);
    if ($v->fails()) { $this->error($v->errors()->first()); return 1; }
    User::forceCreate(['name'=>$name,'email'=>$email,'password'=>Hash::make($password),'role'=>$role]); $this->info('Staff account created. No public registration is enabled.');
});
Artisan::command('staff:password', function () {
    $email=$this->ask('Staff email'); $u=User::where('email',$email)->firstOrFail(); $password=$this->secret('New password (at least 12 characters)');
    if (strlen($password)<12) { $this->error('Password too short.'); return 1; }
    $u->forceFill(['password'=>Hash::make($password),'remember_token'=>null])->save();
    \Illuminate\Support\Facades\DB::table('sessions')->where('user_id',$u->id)->delete(); $this->info('Password reset; database sessions revoked.');
});
Artisan::command('telegram:allow-test {chat_id} {--scope=admin}',function() {
    $id=$this->argument('chat_id'); $scope=$this->option('scope');
    if (!preg_match('/^-100\d+$/',$id) || !in_array($id,config('market.test_chat_ids'),true) || !in_array($scope,['admin','public'])) { $this->error('Use an allowlisted private channel ID and admin/public scope.'); return 1; }
    if (Destination::where('chat_id',$id)->where('mode','production')->exists()) { $this->error('This ID is reserved for a production destination. Use a separate private test channel.'); return 1; }
    Destination::updateOrCreate(['chat_id'=>$id],['name'=>'Private test channel','mode'=>'test','scope'=>$scope,'enabled'=>true]); $this->info('Private test destination added. Production activation is managed separately by an owner.');
});
Artisan::command('recaps:dispatch',function() {
    if (!config('market.scheduling_enabled')) { $this->info('Scheduling disabled.'); return; }
    Publication::where('status','approved')->whereNotNull('scheduled_at')->where('scheduled_at','<=',now())->each(function($p) {
        $owner=User::find($p->approved_by); if (!$owner || $owner->role!=='owner') return;
        try { app(PublishingService::class)->send($p,$owner); } catch (\Throwable) { $this->warn('Publication '.$p->id.' blocked. Review destination and feature gates.'); }
    });
});
Artisan::command('publications:recover',function() {
    $count=Publication::where('status','sending')->where('updated_at','<',now()->subMinute())->update(['status'=>'unknown','error_code'=>'worker_interrupted']);
    $this->info($count.' interrupted send(s) flagged for manual delivery review. Nothing resent.');
});
Schedule::command('recaps:dispatch')->everyMinute()->withoutOverlapping();
