<?php

namespace App\Http\Livewire\Online;

use App\Models\Customer;
use App\Models\MasterSettings;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Twilio\Exceptions\TwilioException;
use Twilio\Rest\Client;

class CustomerRegister extends Component
{
    public $name;
    public $email;
    public $phone;
    public $password;
    public $password_confirmation;
    public $otp;
    public $otpSent = false;

    public function render()
    {
        return view('livewire.online.customer-register')->layout('layouts.public');
    }

    public function sendOtp()
    {
        if (!isSMSEnabled()) {
            $this->otpSent = false;
            $this->addError('otp', 'SMS verification is not configured. You can register without OTP.');
            return;
        }

        if (!$this->validateIdentity()) {
            return;
        }
        if (!preg_match('/^\+[1-9][0-9]{7,14}$/', (string) $this->phone)) {
            $this->addError('phone', 'For SMS verification, enter the mobile number in international format, for example +15551234567.');
            return;
        }

        $site = (new MasterSettings())->siteData();
        $sid = isset($site['sms_account_sid']) ? $site['sms_account_sid'] : '';
        $token = isset($site['sms_auth_token']) ? $site['sms_auth_token'] : '';
        $from = isset($site['sms_twilio_number']) ? $site['sms_twilio_number'] : '';
        if (!$sid || !$token || !$from) {
            $this->addError('otp', 'SMS is enabled but its provider credentials are incomplete. Contact the store administrator.');
            return;
        }

        $rateLimitKey = 'customer-registration-otp:'.sha1(request()->ip().'|'.$this->phone);
        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            $this->addError('otp', 'Too many verification requests. Please wait before trying again.');
            return;
        }
        RateLimiter::hit($rateLimitKey, 600);

        $code = (string) random_int(100000, 999999);
        try {
            (new Client($sid, $token))->messages->create($this->phone, [
                'from' => $from,
                'body' => 'Your Laundry Box verification code is '.$code.'. It expires in 10 minutes.',
            ]);
        } catch (TwilioException $exception) {
            report($exception);
            $this->addError('otp', 'The verification message could not be sent. Please try again later.');
            return;
        }

        session(['customer_registration_otp' => [
            'phone' => $this->phone,
            'hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10)->timestamp,
            'attempts' => 0,
        ]]);
        $this->otpSent = true;
    }

    public function register()
    {
        if (!$this->validateIdentity()) {
            return;
        }
        $this->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (isSMSEnabled() && !$this->verifyOtp()) {
            return;
        }

        $user = DB::transaction(function () {
            $byEmail = Customer::where('email', $this->email)->lockForUpdate()->first();
            $byPhone = Customer::where('phone', $this->phone)->lockForUpdate()->first();

            if ($byEmail && $byPhone && (int) $byEmail->id !== (int) $byPhone->id) {
                throw new \RuntimeException('The email and mobile number match different customer records.');
            }

            $customer = $byEmail ?: $byPhone;
            if ($customer && (int) $customer->user_id > 0) {
                throw new \RuntimeException('An online account is already linked to this customer record.');
            }
            if ($customer && (($customer->email && strcasecmp($customer->email, $this->email) !== 0)
                || $customer->phone !== $this->phone)) {
                throw new \RuntimeException('The customer details do not match the existing customer record.');
            }

            $user = User::create([
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
                'password' => Hash::make($this->password),
                'user_type' => User::TYPE_CUSTOMER,
                'is_active' => 1,
            ]);

            if (!$customer) {
                $customer = new Customer();
                $customer->email = $this->email;
                $customer->phone = $this->phone;
                $customer->address = '';
            }

            $customer->name = $this->name;
            $customer->is_active = 1;
            $customer->user_id = $user->id;
            $customer->save();

            return $user;
        });

        Auth::login($user);
        request()->session()->regenerate();
        session()->forget('customer_registration_otp');

        return redirect()->intended(route('online.checkout'));
    }

    private function validateIdentity()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'required|string|max:40',
        ]);

        $byEmail = Customer::where('email', $this->email)->first();
        $byPhone = Customer::where('phone', $this->phone)->first();
        if ($byEmail && $byPhone && (int) $byEmail->id !== (int) $byPhone->id) {
            $this->addError('phone', 'That email and mobile number belong to different store customer records.');
            return false;
        } elseif (($byEmail && $byEmail->phone !== $this->phone)
            || ($byPhone && $byPhone->email && strcasecmp($byPhone->email, $this->email) !== 0)) {
            $this->addError('phone', 'These details do not match the existing customer record. Please contact the store.');
            return false;
        } elseif (($byEmail && $byEmail->user_id) || ($byPhone && $byPhone->user_id)) {
            $this->addError('email', 'An online account is already linked to this customer.');
            return false;
        } elseif (($byEmail || $byPhone) && !isSMSEnabled()) {
            $this->addError('phone', 'For your security, contact the store to link an existing customer record when SMS verification is unavailable.');
            return false;
        }

        return true;
    }

    private function verifyOtp()
    {
        $verification = session('customer_registration_otp');
        if (!$this->otpSent || !$verification || $verification['phone'] !== $this->phone
            || $verification['expires_at'] < now()->timestamp) {
            $this->addError('otp', 'Request a new verification code before registering.');
            return false;
        }

        if ($verification['attempts'] >= 5) {
            session()->forget('customer_registration_otp');
            $this->otpSent = false;
            $this->addError('otp', 'Too many verification attempts. Request a new code.');
            return false;
        }

        if (!Hash::check((string) $this->otp, $verification['hash'])) {
            $verification['attempts']++;
            session(['customer_registration_otp' => $verification]);
            $this->addError('otp', 'The verification code is incorrect.');
            return false;
        }

        return true;
    }
}
