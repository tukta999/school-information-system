<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

class StudentImportUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('students.import');
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'file' => ['required', 'file', 'mimes:xlsx,csv', 'max:10240'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // TEMP DIAGNOSTIC — remove after root cause of "file failed to upload" is confirmed.
        // Logs only upload metadata (error code/message/size/mime), never file content.
        $file = $this->file('file');

        Log::channel('single')->debug('student_import.upload_diagnostic', [
            'has_file' => $file !== null,
            'error_code' => $file?->getError(),
            'error_message' => $file?->getErrorMessage(),
            'is_valid' => $file?->isValid(),
            'client_mime_type' => $file?->getClientMimeType(),
            'guessed_mime_type' => $file && $file->isValid() ? $file->getMimeType() : null,
            'client_original_name' => $file?->getClientOriginalName(),
            'size_bytes' => $file?->getSize(),
            'content_length_header' => $this->server('CONTENT_LENGTH'),
            'content_type_header' => $this->server('CONTENT_TYPE'),
        ]);
    }
}
