<?php

namespace App\Http\Responses;

use App\Support\DefaultPage;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = Auth::user();

        if ($user) {
            // Each role's landing page comes from one place, which is also the 403
            // page's back target.
            return redirect(DefaultPage::for($user));
        }

        return redirect()->intended(Fortify::redirects('login'));
    }
}
