<?php

namespace App\Http\Requests\Setting;

/**
 * Update of an amenity category from the edit form (multipart/form-data).
 * Same rules as SettingAmenityCategoryRequest: the data fields, plus an optional `icon`.
 * Send a new `icon` file to replace it, `deleteIcon=1` to remove it, or neither to keep it.
 */
class SettingAmenityCategoryIconRequest extends SettingAmenityCategoryRequest
{
}
