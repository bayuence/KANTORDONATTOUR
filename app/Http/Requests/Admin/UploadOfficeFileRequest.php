<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadOfficeFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = config('kantordonattour.file_manager.max_upload_kb', 20480);

        return [
            'folder_id' => ['required', 'exists:office_folders,id'],
            'file' => [
                'required',
                'file',
                "max:{$maxKb}",
                'mimes:pdf,jpg,jpeg,png,gif,webp,svg,doc,docx,xls,xlsx,csv,ppt,pptx,txt,zip',
            ],
        ];
    }
}
