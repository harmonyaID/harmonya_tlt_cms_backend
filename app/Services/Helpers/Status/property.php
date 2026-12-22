<?php

if (!function_exists("errPropertyTypeGet")) {
    function errPropertyTypeGet($internalMsg = "")
    {
        error(404, "Property type not found", $internalMsg);
    }
}

if (!function_exists("errPropertyTypeSave")) {
    function errPropertyTypeSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property type", $internalMsg);
    }
}

if (!function_exists("errPropertyTypeUpdate")) {
    function errPropertyTypeUpdate($internalMsg = "", $status = 500)
    {
        error($status, "Unable to update property type", $internalMsg);
    }
}

if (!function_exists("errPropertyTypeDelete")) {
    function errPropertyTypeDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property type", $internalMsg);
    }
}

if (!function_exists("errPropertyAreaGet")) {
    function errPropertyAreaGet($internalMsg = "")
    {
        error(404, "Property area not found", $internalMsg);
    }
}

if (!function_exists("errPropertyAreaSave")) {
    function errPropertyAreaSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property area", $internalMsg);
    }
}

if (!function_exists("errPropertyAreaUpdate")) {
    function errPropertyAreaUpdate($internalMsg = "", $status = 500)
    {
        error($status, "Unable to update property area", $internalMsg);
    }
}

if (!function_exists("errPropertyAreaDelete")) {
    function errPropertyAreaDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property area", $internalMsg);
    }
}

if (!function_exists("errPropertySourceTypeGet")) {
    function errPropertySourceTypeGet($internalMsg = "")
    {
        error(404, "Property source type not found", $internalMsg);
    }
}

if (!function_exists("errPropertySourceTypeSave")) {
    function errPropertySourceTypeSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property source type", $internalMsg);
    }
}

if (!function_exists("errPropertySourceTypeUpdate")) {
    function errPropertySourceTypeUpdate($internalMsg = "", $status = 500)
    {
        error($status, "Unable to update property source type", $internalMsg);
    }
}

if (!function_exists("errPropertySourceTypeDelete")) {
    function errPropertySourceTypeDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property source type", $internalMsg);
    }
}

if (!function_exists("errPropertyRoomTypeGet")) {
    function errPropertyRoomTypeGet($internalMsg = "")
    {
        error(404, "Property room type not found", $internalMsg);
    }
}

if (!function_exists("errPropertyRoomTypeSave")) {
    function errPropertyRoomTypeSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property room type", $internalMsg);
    }
}

if (!function_exists("errPropertyRoomTypeUpdate")) {
    function errPropertyRoomTypeUpdate($internalMsg = "", $status = 500)
    {
        error($status, "Unable to update property room type", $internalMsg);
    }
}

if (!function_exists("errPropertyRoomTypeDelete")) {
    function errPropertyRoomTypeDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property room type", $internalMsg);
    }
}

if (!function_exists("errPropertyBedTypeGet")) {
    function errPropertyBedTypeGet($internalMsg = "")
    {
        error(404, "Property bed type not found", $internalMsg);
    }
}

if (!function_exists("errPropertyBedTypeSave")) {
    function errPropertyBedTypeSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property bed type", $internalMsg);
    }
}

if (!function_exists("errPropertyBedTypeUpdate")) {
    function errPropertyBedTypeUpdate($internalMsg = "", $status = 500)
    {
        error($status, "Unable to update property bed type", $internalMsg);
    }
}

if (!function_exists("errPropertyBedTypeDelete")) {
    function errPropertyBedTypeDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property bed type", $internalMsg);
    }
}

if (!function_exists("errPropertyTagGet")) {
    function errPropertyTagGet($internalMsg = "")
    {
        error(404, "Property tag not found", $internalMsg);
    }
}

if (!function_exists("errPropertyTagSave")) {
    function errPropertyTagSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property tag", $internalMsg);
    }
}

if (!function_exists("errPropertyTagUpdate")) {
    function errPropertyTagUpdate($internalMsg = "", $status = 500)
    {
        error($status, "Unable to update property tag", $internalMsg);
    }
}

if (!function_exists("errPropertyTagDelete")) {
    function errPropertyTagDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property tag", $internalMsg);
    }
}

if (!function_exists("errPropertyGet")) {
    function errPropertyGet($internalMsg = "")
    {
        error(404, "Property not found", $internalMsg);
    }
}

if (!function_exists("errPropertySave")) {
    function errPropertySave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property", $internalMsg);
    }
}

if (!function_exists("errPropertyUpdate")) {
    function errPropertyUpdate($internalMsg = "", $status = 500)
    {
        error($status, "Unable to update property", $internalMsg);
    }
}

if (!function_exists("errPropertyDelete")) {
    function errPropertyDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property", $internalMsg);
    }
}

if (!function_exists("errPropertyPhotoGet")) {
    function errPropertyPhotoGet($internalMsg = "")
    {
        error(404, "Property photo not found", $internalMsg);
    }
}

if (!function_exists("errPropertyPhotoSave")) {
    function errPropertyPhotoSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property photo", $internalMsg);
    }
}

if (!function_exists("errPropertyPhotoDelete")) {
    function errPropertyPhotoDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property photo", $internalMsg);
    }
}

if (!function_exists("errPropertyReviewGet")) {
    function errPropertyReviewGet($internalMsg = "")
    {
        error(404, "Property review not found", $internalMsg);
    }
}

if (!function_exists("errPropertyReviewSave")) {
    function errPropertyReviewSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property review", $internalMsg);
    }
}

if (!function_exists("errPropertyReviewUpdate")) {
    function errPropertyReviewUpdate($internalMsg = "", $status = 500)
    {
        error($status, "Unable to update property review", $internalMsg);
    }
}

if (!function_exists("errPropertyReviewDelete")) {
    function errPropertyReviewDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property review", $internalMsg);
    }
}

if (!function_exists("errPropertyContactFormGet")) {
    function errPropertyContactFormGet($internalMsg = "")
    {
        error(404, "Property contact form not found", $internalMsg);
    }
}

if (!function_exists("errPropertyContactFormSave")) {
    function errPropertyContactFormSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property contact form", $internalMsg);
    }
}

if (!function_exists("errPropertyContactFormDelete")) {
    function errPropertyContactFormDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property contact form", $internalMsg);
    }
}

if (!function_exists("errPropertyInquiryFormGet")) {
    function errPropertyInquiryFormGet($internalMsg = "")
    {
        error(404, "Property inquiry form not found", $internalMsg);
    }
}

if (!function_exists("errPropertyInquiryFormSave")) {
    function errPropertyInquiryFormSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property inquiry form", $internalMsg);
    }
}

if (!function_exists("errPropertyInquiryFormDelete")) {
    function errPropertyInquiryFormDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property inquiry form", $internalMsg);
    }
}

if (!function_exists("errPropertyManagementFormGet")) {
    function errPropertyManagementFormGet($internalMsg = "")
    {
        error(404, "Property management form not found", $internalMsg);
    }
}

if (!function_exists("errPropertyManagementFormSave")) {
    function errPropertyManagementFormSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property management form", $internalMsg);
    }
}

if (!function_exists("errPropertyManagementFormDelete")) {
    function errPropertyManagementFormDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property management form", $internalMsg);
    }
}

if (!function_exists("errPropertyFeatureGet")) {
    function errPropertyFeatureGet($internalMsg = "")
    {
        error(404, "Property feature not found", $internalMsg);
    }
}

if (!function_exists("errPropertyFeatureSave")) {
    function errPropertyFeatureSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property feature", $internalMsg);
    }
}

if (!function_exists("errPropertyFeatureUpdate")) {
    function errPropertyFeatureUpdate($internalMsg = "", $status = 500)
    {
        error($status, "Unable to update property feature", $internalMsg);
    }
}

if (!function_exists("errPropertyFeatureDelete")) {
    function errPropertyFeatureDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property feature", $internalMsg);
    }
}

if (!function_exists("errPropertyVariantGet")) {
    function errPropertyVariantGet($internalMsg = "")
    {
        error(404, "Property variant not found", $internalMsg);
    }
}

if (!function_exists("errPropertyVariantSave")) {
    function errPropertyVariantSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property variant", $internalMsg);
    }
}

if (!function_exists("errPropertyVariantUpdate")) {
    function errPropertyVariantUpdate($internalMsg = "", $status = 500)
    {
        error($status, "Unable to update property variant", $internalMsg);
    }
}

if (!function_exists("errPropertyVariantDelete")) {
    function errPropertyVariantDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property variant", $internalMsg);
    }
}

if (!function_exists("errPropertyVariantPhotoGet")) {
    function errPropertyVariantPhotoGet($internalMsg = "")
    {
        error(404, "Property variant photo not found", $internalMsg);
    }
}

if (!function_exists("errPropertyVariantPhotoSave")) {
    function errPropertyVariantPhotoSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property variant photo", $internalMsg);
    }
}

if (!function_exists("errPropertyVariantPhotoDelete")) {
    function errPropertyVariantPhotoDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property variant photo", $internalMsg);
    }
}

if (!function_exists("errPropertyVariantReviewGet")) {
    function errPropertyVariantReviewGet($internalMsg = "")
    {
        error(404, "Property variant review not found", $internalMsg);
    }
}

if (!function_exists("errPropertyVariantReviewSave")) {
    function errPropertyVariantReviewSave($internalMsg = "", $status = 500)
    {
        error($status, "Unable to save property variant review", $internalMsg);
    }
}

if (!function_exists("errPropertyVariantReviewUpdate")) {
    function errPropertyVariantReviewUpdate($internalMsg = "", $status = 500)
    {
        error($status, "Unable to update property variant review", $internalMsg);
    }
}

if (!function_exists("errPropertyVariantReviewDelete")) {
    function errPropertyVariantReviewDelete($internalMsg = "", $status = 500)
    {
        error($status, "Unable to delete property variant review", $internalMsg);
    }
}
