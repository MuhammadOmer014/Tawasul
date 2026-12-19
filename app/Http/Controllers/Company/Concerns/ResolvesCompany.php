<?php

namespace App\Http\Controllers\Company\Concerns;

use App\Models\Company;
use Illuminate\Http\Request;

trait ResolvesCompany
{
    /**
     * The company this person runs. The route's middleware has already made
     * sure there is one.
     */
    protected function company(Request $request): Company
    {
        $company = $request->user('web')->managedCompany();

        abort_if($company === null, 403);

        return $company;
    }
}
