<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Ticket;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketAttachmentController extends Controller
{
    public function __invoke(Ticket $ticket, Media $attachment): StreamedResponse
    {
        $this->authorize('view', $ticket);

        abort_unless($attachment->collection_name === 'attachments', 404);

        $owner = $attachment->model;
        abort_unless(
            ($owner instanceof Ticket && $owner->is($ticket))
                || ($owner instanceof Comment && $owner->ticket_id === $ticket->getKey()),
            404,
        );

        $disk = Storage::disk($attachment->disk);
        $path = $attachment->getPathRelativeToRoot();
        abort_unless($disk->exists($path), 404);

        $inlineImage = in_array($attachment->mime_type, ['image/jpeg', 'image/png'], true);

        return $disk->response($path, $attachment->file_name, [
            'Content-Type' => $inlineImage ? $attachment->mime_type : 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $inlineImage ? 'inline' : 'attachment');
    }
}
