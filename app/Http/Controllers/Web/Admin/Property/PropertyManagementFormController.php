<?php

namespace App\Http\Controllers\Web\Admin\Property;

use App\Algorithms\Property\PropertyManagementFormAlgo;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeMailStatusRequest;
use App\Http\Requests\Property\PropertyManagementFormRequest;
use App\Models\Property\PropertyManagementForm;
use App\Parser\Property\PropertyManagementFormParser;
use App\Services\Constant\Access\AccessPermissionName;
use Illuminate\Http\Request;

class PropertyManagementFormController extends Controller
{
    public function __construct()
    {
        if (config('auth.with-permission')) {

            $this->middleware(function ($request, $next) {
                has_permission_staff(AccessPermissionName::STAFF_PROPERTY_CONTACT_FORM_VIEW);
                return $next($request);
            })->only(['get', 'detail']);

            $this->middleware(function ($request, $next) {
                has_permission_staff(AccessPermissionName::STAFF_PROPERTY_CONTACT_FORM_CREATE);
                return $next($request);
            })->only(['create']);

            $this->middleware(function ($request, $next) {
                has_permission_staff(AccessPermissionName::STAFF_PROPERTY_CONTACT_FORM_UPDATE);
                return $next($request);
            })->only(['markAsRead', 'changeStatus']);

            $this->middleware(function ($request, $next) {
                has_permission_staff(AccessPermissionName::STAFF_PROPERTY_CONTACT_FORM_DELETE);
                return $next($request);
            })->only(['delete']);
        }
    }

    public function get(Request $request)
    {
        $forms = PropertyManagementForm::filter($request)->with('type')->getOrPaginate($request);
        return success(PropertyManagementFormParser::briefs($forms), pagination: pagination($forms));
    }

    public function detail($id)
    {
        $form = PropertyManagementForm::with('type')->find($id);
        if (!$form) {
            errPropertyManagementFormGet();
        }

        return success(PropertyManagementFormParser::first($form));
    }

    public function create(PropertyManagementFormRequest $request)
    {
        $algo = new PropertyManagementFormAlgo();
        return $algo->create($request);
    }

    public function delete($id)
    {
        $algo = new PropertyManagementFormAlgo((int)$id);
        return $algo->delete();
    }

    public function markAsRead($id)
    {
        $algo = new PropertyManagementFormAlgo((int)$id);
        return $algo->markAsRead();
    }

    public function changeStatus($id, ChangeMailStatusRequest $request)
    {
        $algo = new PropertyManagementFormAlgo((int)$id);
        return $algo->changeStatus($request);
    }
}
