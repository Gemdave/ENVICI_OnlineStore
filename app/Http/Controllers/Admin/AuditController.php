<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MailLog;

class AuditController extends Controller
{
    // Show the audit trail and the most recent outgoing emails.
    public function index()
    {
        return view('admin.audit', [
            'logs' => AuditLog::with('user')->latest('id')->paginate(40),
            'mails' => MailLog::latest('id')->limit(30)->get(),
        ]);
    }
}
