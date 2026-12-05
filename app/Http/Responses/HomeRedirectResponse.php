<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\RegisterResponse;
use Symfony\Component\HttpFoundation\Response;

/** After web login/registration, members go to their portal and staff to the dashboard. */
class HomeRedirectResponse implements LoginResponse, RegisterResponse
{
    /** @param  Request  $request */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false], 200);
        }

        $home = $request->user()?->isCustomer() ? route('portal') : route('dashboard');

        return redirect()->intended($home);
    }
}
