<?php

namespace App\Livewire\RegisterAndLogin;

use App\Models\User;
use App\Services\MailService;
use App\Services\RegionService;
use App\Services\SettingService;
use App\Support\PhoneNumberNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class Login extends Component
{
    public $mobile = "";
    public $country_code = "20";
    public $password = "";

    public function mount()
    {
        $this->country_code = $this->resolveDefaultDialCode();
        $this->mobile = (config('constants.ALLOW_MODIFICATION') == 0) ? "01000000000" : "";
        $this->password = (config('constants.ALLOW_MODIFICATION') == 0) ? "12345678" : "";
    }

    private function resolveDefaultDialCode(): string
    {
        try {
            $region = app(RegionService::class)->current();
            if ($region && in_array(strtoupper((string) $region->country_code), ['EG', 'SA'], true)) {
                return PhoneNumberNormalizer::defaultDialCodeForRegion($region->country_code);
            }
        } catch (\Throwable) {
        }

        try {
            $system_settings = app(SettingService::class)->getSettings('system_settings', true);
            $decoded = is_string($system_settings) ? json_decode($system_settings, true) : (array) $system_settings;
            if (! empty($decoded['country_code'])) {
                return ltrim((string) $decoded['country_code'], '+');
            }
        } catch (\Throwable) {
        }

        return ltrim((string) env('DEFAULT_COUNTRY_CODE', '20'), '+') ?: '20';
    }

    public function render()
    {
        $system_settings = app(SettingService::class)->getSettings('system_settings', true);
        $system_settings = json_decode((string) $system_settings, true) ?: [];

        $defaultDialCode = $this->country_code ?: $this->resolveDefaultDialCode();
        $defaultCountry = PhoneNumberNormalizer::isoFromDialCode($defaultDialCode, 'eg');

        return view('livewire.' . config('constants.theme') . '.register-and-login.login', [
            'system_settings' => $system_settings,
            'default_country' => $defaultCountry,
            'default_dial_code' => $defaultDialCode,
            'country_list' => PhoneNumberNormalizer::countries(),
        ])->title("Sign In |");
    }

    public function login(Request $request)
    {
        $validator = Validator::make([
            'mobile' => $this->mobile,
            'password' => $this->password,
        ], [
            'mobile' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            $this->dispatch('validationErrorshow', ['data' => $validator->errors()]);

            return;
        }

        $parsed = PhoneNumberNormalizer::parse((string) $this->mobile, (string) $this->country_code);
        $this->country_code = $parsed['dial_code'];

        $candidates = $parsed['candidates'];
        $user = $candidates !== []
            ? User::whereIn('mobile', $candidates)->first()
            : null;

        if (! $user) {
            $errors = Validator::make([], [])->errors();
            $errors->add('mobile', labels('front_messages.mobile_not_registered', 'Mobile Number is Not Registered'));
            $this->dispatch('validationErrorshow', ['data' => $errors]);

            return;
        }

        if ($user->active != 1) {
            return $this->dispatch('showError', labels('front_messages.account_deactivated', 'Your account has been deactivated.'));
        }

        $device = $request->header('sec-ch-ua-platform');
        $date = new \DateTime();
        $currentDateTime = $date->format('Y-m-d H:i:s');
        $timeZone = $date->getTimezone()->getName();

        $validate = [
            'mobile' => $user->mobile,
            'password' => $this->password,
        ];

        if (Auth::attempt($validate)) {
            try {
                app(MailService::class)->sendMailTemplate(to: $user['email'], template_key: "user_login", data: [
                    "username" => $user['username'],
                    "device" => $device,
                    "currentDateTime" => $currentDateTime,
                    "timeZone" => $timeZone,
                ]);
            } catch (\Throwable $th) {
            }

            $this->dispatch('showSuccess', labels('front_messages.user_logged_in_successfully', 'User Logged in Successfully'));

            return redirect('/');
        }

        return $this->dispatch('showError', labels('front_messages.invalid_credentials', 'Invalid Credentials'));
    }
}
