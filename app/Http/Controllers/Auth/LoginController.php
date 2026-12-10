<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected function authenticated(Request $request, $user)
    {
        $intended = $request->session()->pull('verification.intended');
        if ($intended === null) {
            return redirect()->to($user->portalHome());
        }

        $target = route('verification.verify', [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);
        if (is_string($intended)
            && str_starts_with($target, $request->getSchemeAndHttpHost().'/')
            && explode('?', $intended, 2)[0] === $target
            && ! preg_match('/[\x00-\x20\x7f#]/', $intended)) {
            $verification = Request::create($intended);
            $expires = $verification->query('expires');
            $signature = $verification->query('signature');
            if (is_string($expires) && ctype_digit($expires) && is_string($signature)
                && URL::hasValidSignature($verification)) {
                return redirect()->to($intended);
            }
        }

        return redirect()->to($user->portalHome())
            ->with('warning', __('This email verification link is invalid, has expired, or belongs to another account.'));
    }

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }
}
