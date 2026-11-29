<?php

// Append this declaration (without the PHP opener) to routes/mcp-admin.php via the signed release.
\Illuminate\Support\Facades\Route::get('/api/servernet-brain/v1/audit', \App\Http\Controllers\Mcp\BrainAuditController::class)
    ->middleware('throttle:15,1,servernet-brain-audit')->name('servernet-brain.audit');
