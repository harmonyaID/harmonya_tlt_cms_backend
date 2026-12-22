<?php

namespace App\Http\Controllers\Public\Property;

use App\Algorithms\Property\PropertyManagementFormAlgo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Property\PropertyManagementFormRequest;

class PropertyManagementFormController extends Controller
{
    public function create(PropertyManagementFormRequest $request)
    {
        $algo = new PropertyManagementFormAlgo();
        return $algo->create($request);
    }
}
