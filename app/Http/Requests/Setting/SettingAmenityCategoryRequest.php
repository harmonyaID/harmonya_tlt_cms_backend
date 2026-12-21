<?php

namespace App\Http\Requests\Setting;

use Logia\Core\Validation\Support\FormRequest;

class SettingAmenityCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * multipart/form-data (sent because of the icon upload) turns true / false into the
     * strings "true" / "false", which the boolean rule rejects.
     */
    protected function prepareForValidation()
    {
        // The admin form sends `deletedIcon`; accept it as `deleteIcon`.
        if (!$this->has('deleteIcon') && $this->has('deletedIcon')) {
            $this->merge(['deleteIcon' => $this->input('deletedIcon')]);
        }

        $value = $this->input('deleteIcon');

        if (is_string($value) && ($bool = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)) !== null) {
            $this->merge(['deleteIcon' => $bool]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     * `icon` is optional: send a new file to replace it, `deleteIcon=1` to remove it,
     * or neither to keep the current icon.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'name' => 'required|string',
            'icon' => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:2048',
            'order' => 'nullable|integer',
            'deleteIcon' => 'nullable|boolean',
        ];
    }
}
