<?php

namespace App\Support;

use App\Models\DesignFile;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class DesignUploader
{
    // File types the system knows how to accept, with their real MIME types.
    public const SUPPORTED = [
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'pdf' => ['application/pdf'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
    ];

    // Proof of payment may always be one of these types.
    public const PROOF_TYPES = ['png', 'jpg', 'pdf'];

    // Design file types currently switched on by the admin (PNG by default).
    public static function allowedTypes(): array
    {
        $chosen = array_filter(array_map('trim', explode(',', (string) Setting::get('allowed_upload_types'))));
        $allowed = array_values(array_intersect($chosen, array_keys(self::SUPPORTED)));

        return $allowed ?: ['png'];
    }

    // Check extension, real file content type and size; return an error message or null when fine.
    public static function validate(UploadedFile $file, array $allowedExts): ?string
    {
        if (! $file->isValid()) {
            return 'The upload failed. Please try again with a smaller file.';
        }

        $ext = strtolower($file->getClientOriginalExtension());
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;

        if (! in_array($ext, $allowedExts, true)) {
            return 'Only '.strtoupper(implode(', ', $allowedExts)).' files are accepted.';
        }

        if (! in_array($file->getMimeType(), self::SUPPORTED[$ext], true)) {
            return 'That file does not look like a real '.strtoupper($ext).' file.';
        }

        $maxKb = Setting::int('upload_max_kb');
        if ($file->getSize() > $maxKb * 1024) {
            return 'The file is too large (maximum '.round($maxKb / 1024, 1).' MB).';
        }

        return null;
    }

    // Save a customer's design file and record it.
    public static function storeDesign(UploadedFile $file, User $owner): DesignFile
    {
        return DesignFile::create([
            'user_id' => $owner->id,
            'path' => $file->store('designs/'.$owner->id, 'local'),
            'original_name' => $file->getClientOriginalName(),
            'mime' => (string) $file->getMimeType(),
            'size_bytes' => (int) $file->getSize(),
        ]);
    }
}
