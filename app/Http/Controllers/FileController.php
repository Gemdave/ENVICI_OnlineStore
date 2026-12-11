<?php

namespace App\Http\Controllers;

use App\Models\DesignFile;
use App\Models\PaymentProof;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    // Send a customer's design file to the customer who owns it or to staff.
    public function design(DesignFile $designFile)
    {
        $user = auth()->user();
        abort_unless(! $user->isCustomer() || $this->mine($designFile->user_id), 404);

        return $this->serve($designFile->path, $designFile->mime, $designFile->original_name);
    }

    // Send a proof of payment to the customer who uploaded it or to staff.
    public function proof(PaymentProof $proof)
    {
        $user = auth()->user();
        $proof->load('order');
        abort_unless(! $user->isCustomer() || $this->mine($proof->order->customer_id), 404);

        return $this->serve($proof->path, $proof->mime, $proof->original_name);
    }

    // Stream a private file: images and PDFs inline, everything else as a download.
    private function serve(string $path, string $mime, string $name)
    {
        $full = Storage::disk('local')->path($path);
        abort_unless(is_file($full), 404);

        $inline = str_starts_with($mime, 'image/') || $mime === 'application/pdf';
        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name);

        return response()->file($full, [
            'Content-Type' => $mime,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
