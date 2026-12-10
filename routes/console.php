<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
Artisan::command('business:user {email} {--role=staff}',function(){
    $name=$this->ask('Full name'); $password=$this->secret('Password (minimum 12 characters)');
    $data=['name'=>$name,'email'=>$this->argument('email'),'password'=>$password,'role'=>$this->option('role')];
    $v=Validator::make($data,['name'=>'required|string|max:120','email'=>'required|email:rfc|max:190|unique:users,email','password'=>'required|string|min:12|max:72','role'=>'required|in:owner,staff']);
    if ($v->fails()) { foreach($v->errors()->all() as $e) $this->error($e); return 1; }
    $data['password']=Hash::make($password); User::create($data); $this->info('Account created.'); return 0;
})->purpose('Create a named owner or staff account interactively');
