<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only the people who run a team reach the team screens: the company's owner
 * and anyone the team has made an admin.
 */
class EnsureManagesCompany
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user('web')?->managedCompany() === null, 403, __('You do not run a company team.'));

        return $next($request);
    }
}
