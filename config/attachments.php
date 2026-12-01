<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Disk
    |--------------------------------------------------------------------------
    |
    | Uploads are never served directly. The default "local" disk is not
    | public, so a file can only be read through AttachmentController, which
    | checks who is asking.
    |
    */

    'disk' => env('ATTACHMENTS_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    |
    | The largest file in kilobytes, and the extensions that may be uploaded.
    | Server limits (upload_max_filesize, post_max_size) apply on top of this.
    |
    */

    'max_kilobytes' => (int) env('ATTACHMENTS_MAX_KILOBYTES', 10240),

    'extensions' => ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx'],

    /*
    |--------------------------------------------------------------------------
    | Unattached uploads
    |--------------------------------------------------------------------------
    |
    | A file whose form was never saved is removed by the scheduled
    | `model:prune` after this many hours.
    |
    */

    'unattached_ttl_hours' => (int) env('ATTACHMENTS_UNATTACHED_TTL_HOURS', 24),

];
