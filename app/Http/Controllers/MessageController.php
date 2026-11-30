<?php
namespace App\Http\Controllers;

use App\Events\MessageDelivered;
use App\Events\MessageSent;
use App\Events\UserTyping;
use App\Events\MessageRead as MessageReadEvent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageRead;
use App\Models\MessageReaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MessageController extends Controller
{
    public function store(Request $request, Conversation $conversation)
    {
        $user = auth()->user();

        // Vérifier accès
        if (!$conversation->participants()->where('user_id', $user->id)->exists()) {
            abort(403);
        }

        $request->validate([
            'type'        => 'required|in:text,image,video,audio,file,sticker,emoji',
            'content'     => 'nullable|string|max:10000',
            'file'        => 'nullable|file|max:512000', // 500 Mo max
            'reply_to_id' => 'nullable|exists:messages,id',
            'sticker_url' => 'nullable|string',
        ]);

        $data = [
            'conversation_id' => $conversation->id,
            'sender_id'       => $user->id,
            'type'            => $request->type,
            'reply_to_id'     => $request->reply_to_id,
        ];

        // Traitement selon le type
        if ($request->type === 'text' || $request->type === 'emoji') {
            $data['content'] = $request->content;

        } elseif ($request->type === 'sticker') {
            $data['content'] = $request->sticker_url;

        } elseif (in_array($request->type, ['image', 'video', 'audio', 'file'], true)) {
            if (!$request->hasFile('file') || !$request->file('file')->isValid()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Fichier manquant ou trop volumineux pour la configuration PHP actuelle.',
                ], 422);
            }

            $file = $request->file('file');
            $folder = match($request->type) {
                'image' => 'images',
                'video' => 'videos',
                'audio' => 'audios',
                default => 'files',
            };

            $path = $this->storeUploadedFile($file, $folder);

            $data['content']   = $path;
            $data['file_name'] = $file->getClientOriginalName();
            $data['file_size'] = $file->getSize();
            $data['file_mime'] = $file->getMimeType();

            // Durée pour audio/video (nécessite ffprobe côté serveur ou metadata JS)
            if ($request->has('duration')) {
                $data['duration'] = (int) $request->duration;
            }

            // Dimensions pour images
            if ($request->type === 'image') {
                [$width, $height] = @getimagesize($file->getRealPath()) ?: [null, null];
                $data['metadata'] = ['width' => $width, 'height' => $height];
            }
        }

        $message = Message::create($data);

        // Marquer la conversation avec last_message_at
        $conversation->update(['last_message_at' => now()]);

        $message->load([
            'sender:id,name,username,avatar,status',
            'replyTo.sender:id,name',
            'reactions.user:id,name,avatar',
            'reads:message_id,user_id,read_at',
        ]);

        // Diffuser en temps réel
        event(new MessageSent($message));

        // Notifier les autres participants (hors muted)
        $otherParticipants = $conversation->participants()
            ->where('user_id', '!=', $user->id)
            ->wherePivot('is_muted', false)
            ->get();

        foreach ($otherParticipants as $participant) {
            $participant->notify(new \App\Notifications\NewMessageNotification($message));
        }

        return response()->json([
            'success'    => true,
            'message_id' => $message->id,
            'message'    => $message,
        ]);
    }

    public function markDelivered(Conversation $conversation)
    {
        $user = auth()->user();

        if (!$conversation->participants()->where('user_id', $user->id)->exists()) {
            abort(403);
        }

        $now = now();
        $updated = $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('delivered_at')
            ->update(['delivered_at' => $now]);

        if ($updated > 0) {
            event(new MessageDelivered($conversation->id, $user->id, $now->toISOString()));
        }

        return response()->json(['success' => true, 'updated' => $updated]);
    }

    public function markRead(Conversation $conversation)
    {
        $user = auth()->user();

        if (!$conversation->participants()->where('user_id', $user->id)->exists()) {
            abort(403);
        }

        $now = now();

        // Tout message lu est aussi considéré comme livré
        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('delivered_at')
            ->update(['delivered_at' => $now]);

        // Marquer tous les messages non lus comme lus
        $unreadMessages = $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereDoesntHave('reads', fn($q) => $q->where('user_id', $user->id))
            ->get();

        foreach ($unreadMessages as $message) {
            MessageRead::firstOrCreate([
                'message_id' => $message->id,
                'user_id'    => $user->id,
            ], ['read_at' => $now]);
        }

        // Mettre à jour le pivot
        $conversation->participants()->updateExistingPivot($user->id, ['last_read_at' => $now]);

        // Diffuser l'event de lecture
        event(new MessageReadEvent($conversation->id, $user->id, $now->toISOString()));

        return response()->json(['success' => true]);
    }

    public function typing(Request $request, Conversation $conversation)
    {
        $user = auth()->user();
        event(new UserTyping(
            $conversation->id,
            $user->id,
            $user->name,
            (bool) $request->is_typing
        ));
        return response()->json(['success' => true]);
    }

    public function react(Request $request, Message $message)
    {
        $request->validate(['emoji' => 'required|string']);
        $user = auth()->user();

        $existing = MessageReaction::where([
            'message_id' => $message->id,
            'user_id'    => $user->id,
            'emoji'      => $request->emoji,
        ])->first();

        if ($existing) {
            $existing->delete();
            $action = 'removed';
        } else {
            MessageReaction::create([
                'message_id' => $message->id,
                'user_id'    => $user->id,
                'emoji'      => $request->emoji,
            ]);
            $action = 'added';
        }

        // Re-diffuser le message mis à jour
        $message->load(['sender', 'reactions.user', 'reads']);
        event(new MessageSent($message));

        return response()->json(['success' => true, 'action' => $action]);
    }

    public function edit(Request $request, Message $message)
    {
        $user = auth()->user();
        if ($message->sender_id !== $user->id) abort(403);
        if ($message->type !== 'text') abort(422, 'Seuls les messages texte peuvent être modifiés.');

        $request->validate(['content' => 'required|string|max:10000']);

        $message->update([
            'content'   => $request->content,
            'is_edited' => true,
            'edited_at' => now(),
        ]);

        event(new MessageSent($message));

        return response()->json(['success' => true]);
    }

    public function destroy(Message $message)
    {
        $user = auth()->user();
        if ($message->sender_id !== $user->id) abort(403);

        $message->update(['is_deleted' => true, 'content' => null]);
        event(new MessageSent($message));

        return response()->json(['success' => true]);
    }

    public function loadMore(Request $request, Conversation $conversation)
    {
        $user = auth()->user();
        if (!$conversation->participants()->where('user_id', $user->id)->exists()) abort(403);

        $messages = $conversation->messages()
            ->with(['sender:id,name,username,avatar,status', 'replyTo.sender:id,name', 'reactions.user:id,name,avatar', 'reads:message_id,user_id,read_at'])
            ->where('is_deleted', false)
            ->where('id', '<', $request->before_id)
            ->latest()
            ->limit(30)
            ->get()
            ->reverse()
            ->values();

        return response()->json(['messages' => $messages, 'has_more' => $messages->count() === 30]);
    }

    private function storeUploadedFile($file, string $folder): string
    {
        $supabaseUrl = config('services.supabase.url');
        $supabaseKey = config('services.supabase.secret');
        $isSupabaseConfigured = $supabaseUrl
            && $supabaseKey
            && !str_contains($supabaseUrl, 'votre-projet')
            && !str_contains($supabaseKey, 'votre_cle');

        if ($isSupabaseConfigured) {
            try {
                return $this->uploadToSupabase($file, $folder);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Supabase upload unavailable, falling back to local public disk', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $file->store($folder, 'public');
    }

    private function uploadToSupabase($file, string $folder): string
    {
        $supabaseUrl = config('services.supabase.url');
        $supabaseKey = config('services.supabase.secret');
        $bucket      = config('services.supabase.bucket', 'messenger-files');
        $fileName    = \Illuminate\Support\Str::uuid() . '.' . $file->getClientOriginalExtension();
        $storagePath = "{$folder}/{$fileName}";
        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Authorization' => "Bearer {$supabaseKey}",
            'Content-Type'  => $file->getMimeType(),
        ])->withBody(
            file_get_contents($file->getRealPath()),
            $file->getMimeType()
        )->post("{$supabaseUrl}/storage/v1/object/{$bucket}/{$storagePath}");

        if ($response->failed()) {
            \Illuminate\Support\Facades\Log::error('Supabase upload failed', [
                'status'   => $response->status(),
                'response' => $response->body(),
            ]);
            throw new \Exception('Upload Supabase échoué : ' . $response->body());
        }

        return "{$supabaseUrl}/storage/v1/object/public/{$bucket}/{$storagePath}";
    }
}
