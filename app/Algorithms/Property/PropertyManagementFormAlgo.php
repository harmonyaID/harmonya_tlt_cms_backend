<?php

namespace App\Algorithms\Property;

use App\Http\Requests\ChangeMailStatusRequest;
use App\Mail\Property\PropertyManagementFormMail;
use App\Models\Property\PropertyManagementForm;
use App\Models\Property\PropertyType;
use App\Services\Constant\Activity\ActivityAction;
use App\Services\Constant\Activity\ActivityType;
use App\Services\Constant\Notification\NotificationType;
use App\Services\Notification\NotificationMailer;
use App\Services\Notification\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PropertyManagementFormAlgo
{
    public function __construct(protected PropertyManagementForm|int|null $managementForm = null)
    {
        if (is_int($this->managementForm)) {
            $this->managementForm = PropertyManagementForm::find($this->managementForm);
            if (!$this->managementForm) {
                errPropertyManagementFormGet();
            }
        }
    }

    public function create(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $propertyTypeId = $request->input('propertyTypeId');
                $propertyType = $request->input('propertyType');

                if (!$propertyTypeId && $propertyType) {
                    $propertyTypeId = PropertyType::where('name', $propertyType)->value('id');
                } elseif ($propertyTypeId && !$propertyType) {
                    $propertyType = PropertyType::whereKey($propertyTypeId)->value('name');
                }

                $this->managementForm = PropertyManagementForm::create([
                    'name' => $request->input('name'),
                    'phoneNumber' => $request->input('phoneNumber'),
                    'email' => $request->input('email'),
                    'propertyName' => $request->input('propertyName'),
                    'propertyTypeId' => $propertyTypeId,
                    'propertyType' => $propertyType,
                    'numberOfRooms' => (string) $request->input('numberOfRooms'),
                    'propertyLocation' => $request->input('propertyLocation'),
                    'serviceOfInterest' => $request->input('serviceOfInterest'),
                    'description' => $request->input('description'),
                ]);

                if (!$this->managementForm) {
                    errPropertyManagementFormSave();
                }

                activity()->setCausedBy()
                    ->setReference($this->managementForm)
                    ->setType(ActivityType::PROPERTY_MANAGEMENT_FORM)
                    ->setAction(ActivityAction::CREATE)
                    ->log('New property management form submitted. Name: ' . $this->managementForm->name);
            });

            $this->managementForm->load('type');

            app(NotificationMailer::class)->toAdmin(new PropertyManagementFormMail($this->managementForm));

            app(NotificationService::class)->notifyStaff(
                NotificationType::PROPERTY_MANAGEMENT_FORM,
                'New property management form',
                $this->managementForm->propertyName . ' - from ' . $this->managementForm->name,
                $this->managementForm
            );

            return success(
                $this->managementForm->fresh()->load('type'),
                'Thank you for your inquiry. Our team will get back to you shortly.'
            );
        } catch (\Error $error) {
            exception($error);
        }
    }

    public function delete()
    {
        try {
            DB::transaction(function () {
                if (!$this->managementForm->delete()) {
                    errPropertyManagementFormDelete();
                }

                activity()->setCausedBy()
                    ->setReference($this->managementForm)
                    ->setType(ActivityType::PROPERTY_MANAGEMENT_FORM)
                    ->setAction(ActivityAction::DELETE)
                    ->log('Delete property management form. Name: ' . $this->managementForm->name);
            });

            return success();
        } catch (\Error $error) {
            exception($error);
        }
    }

    public function markAsRead()
    {
        try {
            DB::transaction(function () {
                $this->managementForm->update(['isRead' => true]);
            });

            return success($this->managementForm->fresh()->load('type'));
        } catch (\Error $error) {
            exception($error);
        }
    }

    public function changeStatus(ChangeMailStatusRequest $request)
    {
        $this->managementForm->update([
            'statusId' => $request->statusId,
        ]);

        return success($this->managementForm->fresh()->load('type'));
    }
}
