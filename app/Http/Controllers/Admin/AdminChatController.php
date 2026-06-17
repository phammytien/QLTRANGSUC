<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminChatController extends Controller
{
    public function index()
    {
        // Lấy danh sách các session chat độc bản cùng tin nhắn cuối cùng và số lượng chưa đọc
        $latestMessageSub = ChatMessage::select('session_id', DB::raw('MAX(id) as max_id'))
            ->groupBy('session_id');

        $chats = ChatMessage::joinSub($latestMessageSub, 'latest', function ($join) {
                $join->on('chat_messages.session_id', '=', 'latest.session_id')
                     ->on('chat_messages.id', '=', 'latest.max_id');
            })
            ->select('chat_messages.*')
            ->orderBy('chat_messages.created_at', 'desc')
            ->get()
            ->map(function ($chat) {
                // Tính số tin nhắn chưa đọc từ phía User cho session này
                $chat->unread_count = ChatMessage::where('session_id', $chat->session_id)
                    ->where('sender', 'user')
                    ->where('is_read', false)
                    ->count();

                // Lấy thông tin User nếu có liên kết
                if ($chat->user_id) {
                    $chat->user = User::find($chat->user_id);
                } else {
                    $chat->user = null;
                }

                return $chat;
            });

        return view('admin.chat.index', compact('chats'));
    }

    public function show($sessionId)
    {
        // Lấy toàn bộ tin nhắn của session này
        $messages = ChatMessage::where('session_id', $sessionId)
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($msg) {
                return [
                    'id' => $msg->id,
                    'sender' => $msg->sender,
                    'message' => $msg->message,
                    'timestamp' => $msg->created_at->format('H:i d/m/Y')
                ];
            });

        // Đánh dấu các tin nhắn của User trong session này là đã đọc
        ChatMessage::where('session_id', $sessionId)
            ->where('sender', 'user')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'messages' => $messages
        ]);
    }

    public function reply(Request $request, $sessionId)
    {
        $request->validate([
            'message' => 'required|string|max:1000'
        ]);

        $messageText = $request->input('message');

        // Tìm user_id đã liên kết với session này (nếu có)
        $userId = ChatMessage::where('session_id', $sessionId)
            ->whereNotNull('user_id')
            ->value('user_id');

        // Lưu tin nhắn trả lời của Admin
        $msg = ChatMessage::create([
            'session_id' => $sessionId,
            'user_id' => $userId,
            'message' => $messageText,
            'sender' => 'admin',
            'is_read' => false // Khách hàng chưa đọc
        ]);

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $msg->id,
                'sender' => $msg->sender,
                'message' => $msg->message,
                'timestamp' => $msg->created_at->format('H:i d/m/Y')
            ]
        ]);
    }

    public function unreadCount()
    {
        $count = ChatMessage::where('sender', 'user')
            ->where('is_read', false)
            ->count();

        return response()->json([
            'success' => true,
            'unread_count' => $count
        ]);
    }
}
