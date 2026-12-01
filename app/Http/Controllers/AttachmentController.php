<?php

namespace App\Http\Controllers;

use App\Actions\Attachments\StoreAttachment;
use App\Http\Requests\StoreAttachmentRequest;
use App\Models\Attachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    /**
     * Upload a file. It belongs to the uploader alone until a form attaches it
     * to a record.
     */
    public function store(StoreAttachmentRequest $request, StoreAttachment $storeAttachment): JsonResponse
    {
        $attachment = $storeAttachment->handle($request->file('file'), $request->user());

        return response()->json($this->payload($attachment), 201);
    }

    /**
     * Download a file, if the user may see the record it belongs to.
     */
    public function show(Request $request, Attachment $attachment): StreamedResponse
    {
        abort_unless($attachment->isAccessibleBy($request->user()), 403);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->name, [
            'Content-Type' => $attachment->mime_type,
            // The file is untrusted content: never let the browser guess its type or open it in place.
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Remove a file, if the user may change the record it belongs to.
     */
    public function destroy(Request $request, Attachment $attachment): Response
    {
        abort_unless($attachment->isAccessibleBy($request->user(), 'update'), 403);

        $attachment->delete();

        return response()->noContent();
    }

    /**
     * @return array{id: int, name: string, size: int, mimeType: string, url: string}
     */
    private function payload(Attachment $attachment): array
    {
        return [
            'id' => $attachment->id,
            'name' => $attachment->name,
            'size' => $attachment->size,
            'mimeType' => $attachment->mime_type,
            'url' => route('attachments.show', $attachment, absolute: false),
        ];
    }
}
