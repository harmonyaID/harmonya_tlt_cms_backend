<?php

use App\Http\Controllers\Web\Admin\Property\PropertyBedTypeController;
use App\Http\Controllers\Web\Admin\Property\PropertyContactFormController;
use App\Http\Controllers\Web\Admin\Property\PropertyInquiryFormController;
use App\Http\Controllers\Web\Admin\Property\PropertyManagementFormController;
use App\Http\Controllers\Web\Admin\Property\PropertyController;
use App\Http\Controllers\Web\Admin\Property\PropertyGuestyConfigurationController;
use App\Http\Controllers\Web\Admin\Property\PropertyPhotoController;
use App\Http\Controllers\Web\Admin\Property\PropertyRelatedController;
use App\Http\Controllers\Web\Admin\Property\PropertyReviewController;
use App\Http\Controllers\Web\Admin\Property\PropertyRoomTypeController;
use App\Http\Controllers\Web\Admin\Property\PropertySourceTypeController;
use App\Http\Controllers\Web\Admin\Property\PropertyTagController;
use App\Http\Controllers\Web\Admin\Property\PropertyAreaController;
use App\Http\Controllers\Web\Admin\Property\PropertyTypeController;
use App\Http\Controllers\Web\Admin\Property\PropertyVariantController;
use App\Http\Controllers\Web\Admin\Property\PropertyVariantGuestySyncController;
use App\Http\Controllers\Web\Admin\Property\PropertyVariantPhotoController;
use App\Http\Controllers\Web\Admin\Property\PropertyVariantRelatedController;
use App\Http\Controllers\Web\Admin\Property\PropertyVariantReviewController;
use Illuminate\Support\Facades\Route;

Route::prefix("properties")
    ->middleware('auth.web.admin')
    ->group(function () {

        Route::get('', [PropertyController::class, 'get']);
        Route::post('', [PropertyController::class, 'create']);

        Route::prefix('types')
            ->group(function () {
                Route::get('', [PropertyTypeController::class, 'get']);
                Route::post('', [PropertyTypeController::class, 'create']);

                Route::prefix('trash')
                    ->group(function () {
                        Route::get('', [PropertyTypeController::class, 'trash']);
                        Route::post('{id}/restore', [PropertyTypeController::class, 'restore']);
                        Route::delete('{id}', [PropertyTypeController::class, 'forceDelete']);
                    });

                Route::get('{id}', [PropertyTypeController::class, 'detail']);
                Route::put('{id}', [PropertyTypeController::class, 'update']);
                Route::delete('{id}', [PropertyTypeController::class, 'delete']);
            });

        Route::prefix('areas')
            ->group(function () {
                Route::get('', [PropertyAreaController::class, 'get']);
                Route::post('', [PropertyAreaController::class, 'create']);

                Route::prefix('trash')
                    ->group(function () {
                        Route::get('', [PropertyAreaController::class, 'trash']);
                        Route::post('{id}/restore', [PropertyAreaController::class, 'restore']);
                        Route::delete('{id}', [PropertyAreaController::class, 'forceDelete']);
                    });

                Route::get('{id}', [PropertyAreaController::class, 'detail']);
                Route::put('{id}', [PropertyAreaController::class, 'update']);
                Route::delete('{id}', [PropertyAreaController::class, 'delete']);
            });

        Route::prefix('room-types')
            ->group(function () {
                Route::get('', [PropertyRoomTypeController::class, 'get']);
                Route::post('', [PropertyRoomTypeController::class, 'create']);

                Route::prefix('trash')
                    ->group(function () {
                        Route::get('', [PropertyRoomTypeController::class, 'trash']);
                        Route::post('{id}/restore', [PropertyRoomTypeController::class, 'restore']);
                        Route::delete('{id}', [PropertyRoomTypeController::class, 'forceDelete']);
                    });

                Route::get('{id}', [PropertyRoomTypeController::class, 'detail']);
                Route::put('{id}', [PropertyRoomTypeController::class, 'update']);
                Route::delete('{id}', [PropertyRoomTypeController::class, 'delete']);
            });

        Route::prefix('bed-types')
            ->group(function () {
                Route::get('', [PropertyBedTypeController::class, 'get']);
                Route::post('', [PropertyBedTypeController::class, 'create']);

                Route::prefix('trash')
                    ->group(function () {
                        Route::get('', [PropertyBedTypeController::class, 'trash']);
                        Route::post('{id}/restore', [PropertyBedTypeController::class, 'restore']);
                        Route::delete('{id}', [PropertyBedTypeController::class, 'forceDelete']);
                    });

                Route::get('{id}', [PropertyBedTypeController::class, 'detail']);
                Route::put('{id}', [PropertyBedTypeController::class, 'update']);
                Route::delete('{id}', [PropertyBedTypeController::class, 'delete']);
            });

        Route::prefix('tags')
            ->group(function () {
                Route::get('', [PropertyTagController::class, 'get']);
                Route::post('', [PropertyTagController::class, 'create']);

                Route::prefix('trash')
                    ->group(function () {
                        Route::get('', [PropertyTagController::class, 'trash']);
                        Route::post('{id}/restore', [PropertyTagController::class, 'restore']);
                        Route::delete('{id}', [PropertyTagController::class, 'forceDelete']);
                    });

                Route::get('{id}', [PropertyTagController::class, 'detail']);
                Route::put('{id}', [PropertyTagController::class, 'update']);
                Route::delete('{id}', [PropertyTagController::class, 'delete']);
            });

        Route::prefix('source-types')
            ->group(function () {
                Route::get('', [PropertySourceTypeController::class, 'get']);
                Route::post('', [PropertySourceTypeController::class, 'create']);

                Route::prefix('trash')
                    ->group(function () {
                        Route::get('', [PropertySourceTypeController::class, 'trash']);
                        Route::post('{id}/restore', [PropertySourceTypeController::class, 'restore']);
                        Route::delete('{id}', [PropertySourceTypeController::class, 'forceDelete']);
                    });

                Route::get('{id}', [PropertySourceTypeController::class, 'detail']);
                Route::put('{id}', [PropertySourceTypeController::class, 'update']);
                Route::delete('{id}', [PropertySourceTypeController::class, 'delete']);
            });

        Route::post('{propertyId}/photos', [PropertyPhotoController::class, 'upload']);
        Route::post('{propertyId}/photos/bulk', [PropertyPhotoController::class, 'bulkUpload']);
        Route::put('{propertyId}/photos/order', [PropertyPhotoController::class, 'reorder']);
        Route::delete('{propertyId}/photos/{photoId}', [PropertyPhotoController::class, 'delete']);

        Route::prefix('reviews')
            ->group(function () {
                Route::get('', [PropertyReviewController::class, 'get']);
                Route::post('', [PropertyReviewController::class, 'create']);

                Route::prefix('trash')
                    ->group(function () {
                        Route::get('', [PropertyReviewController::class, 'trash']);
                        Route::post('{id}/restore', [PropertyReviewController::class, 'restore']);
                        Route::delete('{id}', [PropertyReviewController::class, 'forceDelete']);
                    });

                Route::get('{id}', [PropertyReviewController::class, 'detail']);
                Route::post('{id}', [PropertyReviewController::class, 'update']);
                Route::delete('{id}', [PropertyReviewController::class, 'delete']);
            });

        // Property Contact Form - NOT included in Trash (excluded per request; inquiries are simply hard-deleted)
        Route::prefix('contact-forms')
            ->group(function () {
                Route::get('', [PropertyContactFormController::class, 'get']);
                Route::post('', [PropertyContactFormController::class, 'create']);
                Route::get('{id}', [PropertyContactFormController::class, 'detail']);
                Route::delete('{id}', [PropertyContactFormController::class, 'delete']);
                Route::patch('{id}/read', [PropertyContactFormController::class, 'markAsRead']);
                Route::patch('{id}/status', [PropertyContactFormController::class, 'changeStatus']);
            });

        Route::prefix('inquiry-forms')
            ->group(function () {
                Route::get('', [PropertyInquiryFormController::class, 'get']);
                Route::post('', [PropertyInquiryFormController::class, 'create']);
                Route::get('{id}', [PropertyInquiryFormController::class, 'detail']);
                Route::delete('{id}', [PropertyInquiryFormController::class, 'delete']);
                Route::patch('{id}/read', [PropertyInquiryFormController::class, 'markAsRead']);
                Route::patch('{id}/status', [PropertyInquiryFormController::class, 'changeStatus']);
            });

        Route::prefix('management-forms')
            ->group(function () {
                Route::get('', [PropertyManagementFormController::class, 'get']);
                Route::post('', [PropertyManagementFormController::class, 'create']);
                Route::get('{id}', [PropertyManagementFormController::class, 'detail']);
                Route::delete('{id}', [PropertyManagementFormController::class, 'delete']);
                Route::patch('{id}/read', [PropertyManagementFormController::class, 'markAsRead']);
                Route::patch('{id}/status', [PropertyManagementFormController::class, 'changeStatus']);
            });

        Route::prefix('source-types')
            ->group(function () {
                Route::get('', [PropertySourceTypeController::class, 'get']);
                Route::post('', [PropertySourceTypeController::class, 'create']);
                Route::get('{id}', [PropertySourceTypeController::class, 'detail']);
                Route::put('{id}', [PropertySourceTypeController::class, 'update']);
                Route::delete('{id}', [PropertySourceTypeController::class, 'delete']);
        });
        
        // Guesty API Configuration (Property Management Module)
        Route::prefix('guesty-configuration')
            ->group(function () {
                Route::get('', [PropertyGuestyConfigurationController::class, 'get']);
                Route::put('', [PropertyGuestyConfigurationController::class, 'update']);
                Route::post('test', [PropertyGuestyConfigurationController::class, 'test']);
                Route::get('token', [PropertyGuestyConfigurationController::class, 'token']);
                Route::post('token/refresh', [PropertyGuestyConfigurationController::class, 'refreshToken']);
            });

        Route::prefix('trash')
            ->group(function () {
                Route::get('', [PropertyController::class, 'trash']);
                Route::post('{id}/restore', [PropertyController::class, 'restore']);
                Route::delete('{id}', [PropertyController::class, 'forceDelete']);
            });

        Route::get('{propertyId}/related', [PropertyRelatedController::class, 'get']);
        Route::put('{propertyId}/related', [PropertyRelatedController::class, 'sync']);

        Route::get('{id}', [PropertyController::class, 'detail']);
        Route::post('{id}', [PropertyController::class, 'update']);
        Route::delete('{id}', [PropertyController::class, 'delete']);
    });

// Property Variant - the concrete listing (Guesty / Bookeasy unit) that belongs to a parent Property
Route::prefix("property-variants")
    ->middleware('auth.web.admin')
    ->group(function () {

        Route::get('', [PropertyVariantController::class, 'get']);
        Route::post('', [PropertyVariantController::class, 'create']);

        // Sync data dari Guesty (harus di atas route '{id}')
        Route::post('sync-guesty', [PropertyVariantGuestySyncController::class, 'syncAll']);
        Route::get('sync-guesty/status', [PropertyVariantGuestySyncController::class, 'status']);
        Route::post('{id}/sync-guesty', [PropertyVariantGuestySyncController::class, 'sync']);

        Route::post('{propertyVariantId}/photos', [PropertyVariantPhotoController::class, 'upload']);
        Route::post('{propertyVariantId}/photos/bulk', [PropertyVariantPhotoController::class, 'bulkUpload']);
        Route::put('{propertyVariantId}/photos/order', [PropertyVariantPhotoController::class, 'reorder']);
        Route::delete('{propertyVariantId}/photos/{photoId}', [PropertyVariantPhotoController::class, 'delete']);

        Route::prefix('reviews')
            ->group(function () {
                Route::get('', [PropertyVariantReviewController::class, 'get']);
                Route::post('', [PropertyVariantReviewController::class, 'create']);

                Route::prefix('trash')
                    ->group(function () {
                        Route::get('', [PropertyVariantReviewController::class, 'trash']);
                        Route::post('{id}/restore', [PropertyVariantReviewController::class, 'restore']);
                        Route::delete('{id}', [PropertyVariantReviewController::class, 'forceDelete']);
                    });

                Route::get('{id}', [PropertyVariantReviewController::class, 'detail']);
                Route::post('{id}', [PropertyVariantReviewController::class, 'update']);
                Route::delete('{id}', [PropertyVariantReviewController::class, 'delete']);
            });

        Route::prefix('trash')
            ->group(function () {
                Route::get('', [PropertyVariantController::class, 'trash']);
                Route::post('{id}/restore', [PropertyVariantController::class, 'restore']);
                Route::delete('{id}', [PropertyVariantController::class, 'forceDelete']);
            });

        Route::get('{propertyVariantId}/related', [PropertyVariantRelatedController::class, 'get']);
        Route::put('{propertyVariantId}/related', [PropertyVariantRelatedController::class, 'sync']);

        Route::get('{id}', [PropertyVariantController::class, 'detail']);
        Route::post('{id}', [PropertyVariantController::class, 'update']);
        Route::delete('{id}', [PropertyVariantController::class, 'delete']);
    });
