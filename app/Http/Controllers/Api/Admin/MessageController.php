<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\JsonResponse;

/** Kotak masuk: pesan dari form kontak (dilindungi auth:sanctum). */
class MessageController extends Controller
{
    public function index(): JsonResponse
    {
        $messages = Message::orderByDesc('id')->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar pesan berhasil diambil.',
            'unread' => $messages->where('is_read', false)->count(),
            'data' => $messages->map(fn ($m) => [
                'id' => $m->id,
                'sender_name' => $m->sender_name,
                'sender_email' => $m->sender_email,
                'subject' => $m->subject,
                'body' => $m->body,
                'is_read' => $m->is_read,
                'created_at' => $m->created_at->toIso8601String(),
            ])->values(),
        ]);
    }

    public function markRead(int $id): JsonResponse
    {
        $message = Message::findOrFail($id);
        $message->forceFill(['is_read' => true])->save(); // is_read tidak ada di $fillable, jadi sengaja forceFill

        return response()->json(['status' => 'success', 'message' => 'Pesan ditandai sudah dibaca.', 'data' => ['id' => $message->id, 'is_read' => true]]);
    }

    public function destroy(int $id): JsonResponse
    {
        Message::findOrFail($id)->delete();

        return response()->json(['status' => 'success', 'message' => 'Pesan berhasil dihapus.', 'data' => null]);
    }
}
