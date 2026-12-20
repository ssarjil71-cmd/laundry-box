<?php

namespace App\Http\Livewire;

use App\Models\MasterSettings;
use App\Models\User;
use Livewire\Component;
use Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Str;

class Login extends Component
{
    public $email,$password,$success=false,$forgetpassword=0;
    public $remember = false;
    //Render Page
    public function render()
    {
        return view('livewire.login')->extends('layouts.login_layout')->section('content');
    }
    //Process Login
    public function login()
    {
        $this->validate([
            'email' => 'required|email',
            'password'  => 'required'
        ]);
        if (Auth::attempt(['email' => $this->email, 'password' => $this->password, 'user_type' => '1'], $this->remember)) {
            /* user type admin and login is successful */
            request()->session()->regenerate();
            DB::table('password_resets')->where('email',$this->email)->delete();
            return redirect()->route('admin.dashboard');
        }  
        if (Auth::attempt(['email' => $this->email, 'password' => $this->password, 'user_type' => '2'], $this->remember)) {
            /* user type admin and login is successful */
            request()->session()->regenerate();
            DB::table('password_resets')->where('email',$this->email)->delete();
            return redirect()->route('admin.pos');
        }  
        else {
            /* if the credentials are incorrect */
            $this->addError('login_error','Invalid Email/Password');
        }
    }
    //Initialize Variables
    public function mount()
    {
        if(Auth::user())
        {
            if(Auth::user()->user_type == 1)
            {
                return redirect()->route('admin.dashboard');
            }
        }
        $settings = new MasterSettings();
        $site = $settings->siteData();
        if(isset($site['forget_password_enable']))
        {
            if($site['forget_password_enable'] == 0)
            {
            }
            else{
                $this->forgetpassword =1;
            }
        }
    }
    //Process Forgot Password
    public function forgotpassword()
    {
        if($this->forgetpassword == 1)
        {
            $this->validate([
                'email' => 'required|email',
            ]);
            $user = User::where('email',$this->email)->first();
            if($user)
            {
                $token = Str::random(60);
                DB::table('password_resets')->where('email',$this->email)->delete();
                DB::table('password_resets')->insert([
                    'email' => $this->email,
                    'token' => $token,
                    'created_at' => Carbon::now()
                ]);
                $link = url('reset-password/'.$token);
                $data=[
                    'name'  => $user->name,
                    'link'  => $link,
                ];
                try{
                    Mail::to($user->email)->send(new \App\Mail\ForgotPassword($data));
    
                }
                catch(\Exception $e)
                {
                    $this->addError('login_error','Failed to send mail, Contact an Admin');
                    return 1;
                }
                $this->success = true;
            }
            else{
                $this->addError('login_error','No Accounts are registered with this email');
                return 1;
            }
        }
    }
}