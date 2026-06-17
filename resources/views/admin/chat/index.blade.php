@extends('admin.layouts.app')
@section('title', 'Tư vấn khách hàng')

@section('content')
<div class="chat-dashboard-container">
    <div class="chat-sidebar">
        <div class="chat-sidebar-header">
            <h3>Danh sách hội thoại</h3>
        </div>
        <div class="chat-sessions-list" id="chatSessionsList">
            @forelse($chats as $chat)
                <div class="chat-session-item" data-session-id="{{ $chat->session_id }}" onclick="loadChat('{{ $chat->session_id }}')">
                    <div class="chat-session-avatar">
                        @if($chat->user)
                            {{ substr($chat->user->username ?? $chat->user->fullname ?? $chat->user->email, 0, 1) }}
                        @else
                            K
                        @endif
                    </div>
                    <div class="chat-session-info">
                        <div class="chat-session-name">
                            @if($chat->user)
                                {{ $chat->user->fullname ?? $chat->user->username ?? $chat->user->email }}
                            @else
                                Khách vãng lai #{{ substr($chat->session_id, 0, 6) }}
                            @endif
                        </div>
                        <div class="chat-session-last-msg">
                            @if($chat->sender === 'admin')
                                Bạn: 
                            @elseif($chat->sender === 'bot')
                                Bot: 
                            @endif
                            {!! Str::limit(strip_tags($chat->message), 40) !!}
                        </div>
                    </div>
                    <div class="chat-session-meta">
                        <div class="chat-session-time">{{ $chat->created_at->format('H:i') }}</div>
                        @if($chat->unread_count > 0)
                            <div class="chat-session-badge" id="badge-{{ $chat->session_id }}">{{ $chat->unread_count }}</div>
                        @endif
                    </div>
                </div>
            @empty
                <div style="text-align: center; padding: 20px; color: #888; font-style: italic;">
                    Chưa có cuộc trò chuyện nào.
                </div>
            @endforelse
        </div>
    </div>

    <div class="chat-main">
        <!-- Default State: No conversation selected -->
        <div class="chat-no-selection" id="chatNoSelection">
            <i class="fa-solid fa-comments" style="font-size: 60px; color: #5c6bc0; margin-bottom: 20px;"></i>
            <h3>Chọn một cuộc trò chuyện để bắt đầu tư vấn</h3>
            <p>Danh sách tin nhắn của khách hàng sẽ được đồng bộ tại đây.</p>
        </div>

        <!-- Chat Area (Hidden initially) -->
        <div class="chat-area" id="chatArea" style="display: none;">
            <div class="chat-area-header">
                <div class="chat-current-avatar" id="currentAvatar">K</div>
                <div class="chat-current-info">
                    <h4 id="currentChatName">Khách vãng lai</h4>
                    <span class="chat-status-indicator active">Đang hoạ  động</span>
                </div>
            </div>
            
            <div class="chat-area-messages" id="chatAreaMessages">
                <!-- Tin nhắn load ajax sẽ chèn vào đây -->
            </div>

            <form class="chat-area-input-form" id="chatReplyForm">
                @csrf
                <input type="text" id="replyInput" placeholder="Nhập tin nhắn trả lời..." required autocomplete="off">
                <button type="submit" id="replySendBtn">
                    <i class="fa-solid fa-paper-plane"></i> Gửi
                </button>
            </form>
        </div>
    </div>
</div>

<style>
.chat-dashboard-container {
    display: flex;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    height: calc(100vh - 120px);
    max-height: 800px;
    min-height: 500px;
    overflow: hidden;
    margin: 20px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
}

.chat-sidebar {
    width: 350px;
    border-right: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    background: #f8fafc;
}

.chat-sidebar-header {
    padding: 20px;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
}

.chat-sidebar-header h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 700;
    color: #1e293b;
}

.chat-sessions-list {
    flex-grow: 1;
    overflow-y: auto;
}

.chat-session-item {
    display: flex;
    padding: 15px 20px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    align-items: center;
    transition: all 0.2s ease;
    border-left: 4px solid transparent;
}

.chat-session-item:hover {
    background: #f1f5f9;
}

.chat-session-item.active {
    background: #e2e8f0;
    border-left-color: #3f51b5;
}

.chat-session-avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: #3f51b5;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin-right: 15px;
    font-size: 18px;
    flex-shrink: 0;
}

.chat-session-info {
    flex-grow: 1;
    overflow: hidden;
}

.chat-session-name {
    font-weight: 600;
    color: #0f172a;
    margin-bottom: 4px;
    font-size: 14px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.chat-session-last-msg {
    color: #64748b;
    font-size: 12px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.chat-session-meta {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    margin-left: 10px;
    flex-shrink: 0;
}

.chat-session-time {
    color: #94a3b8;
    font-size: 11px;
    margin-bottom: 5px;
}

.chat-session-badge {
    background: #ff3333;
    color: white;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 10px;
    font-weight: bold;
}

.chat-main {
    flex-grow: 1;
    display: flex;
    flex-direction: column;
    position: relative;
    background: #f8fafc;
}

.chat-no-selection {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    flex-grow: 1;
    color: #64748b;
    text-align: center;
    padding: 20px;
    background: #f8fafc;
}

.chat-no-selection h3 {
    color: #1e293b;
    margin-bottom: 10px;
    font-weight: 600;
}

.chat-area {
    display: flex;
    flex-direction: column;
    height: 100%;
    background: #f8fafc;
}

.chat-area-header {
    padding: 15px 20px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    background: #ffffff;
    box-shadow: 0 1px 2px rgba(0,0,0,0.02);
}

.chat-current-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #3f51b5;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin-right: 15px;
    font-size: 16px;
}

.chat-current-info h4 {
    margin: 0;
    color: #1e293b;
    font-size: 15px;
    font-weight: 600;
}

.chat-status-indicator {
    font-size: 11px;
    color: #64748b;
    display: flex;
    align-items: center;
    gap: 5px;
    margin-top: 2px;
}

.chat-status-indicator::before {
    content: '';
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #ff9100;
}

.chat-status-indicator.active::before {
    background: #00e676;
}

.chat-area-messages {
    flex-grow: 1;
    overflow-y: auto;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 15px;
    background: #f1f5f9;
}

.admin-msg-box {
    display: flex;
    align-items: flex-start;
    max-width: 75%;
}

.admin-msg-box.user {
    align-self: flex-start;
}

.admin-msg-box.bot, .admin-msg-box.admin {
    align-self: flex-end;
    flex-direction: row-reverse;
}

.admin-msg-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #3f51b5;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 13px;
    margin: 0 10px;
    flex-shrink: 0;
}

.admin-msg-box.bot .admin-msg-avatar {
    background: #bfa76a;
    color: #1a237e;
}

.admin-msg-box.admin .admin-msg-avatar {
    background: #2e7d32;
    color: white;
}

.admin-msg-content {
    padding: 10px 14px;
    border-radius: 12px;
    font-size: 13px;
    word-wrap: break-word;
    position: relative;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
}

.admin-msg-box.user .admin-msg-content {
    background: #ffffff;
    color: #1e293b;
    border: 1px solid #e2e8f0;
    border-top-left-radius: 2px;
}

.admin-msg-box.bot .admin-msg-content {
    background: #fffdf5;
    color: #744210;
    border: 1px solid #fef08a;
    border-top-right-radius: 2px;
}

.admin-msg-box.admin .admin-msg-content {
    background: #3f51b5;
    color: #ffffff;
    border: 1px solid #3f51b5;
    border-top-right-radius: 2px;
}

.admin-msg-time {
    font-size: 10px;
    color: #94a3b8;
    margin-top: 4px;
    display: block;
}

.admin-msg-box.user .admin-msg-time {
    text-align: left;
}

.admin-msg-box.bot .admin-msg-time {
    text-align: right;
    color: #b45309;
}

.admin-msg-box.admin .admin-msg-time {
    text-align: right;
    color: rgba(255, 255, 255, 0.7);
}

.chat-area-input-form {
    padding: 15px 20px;
    border-top: 1px solid #e2e8f0;
    display: flex;
    gap: 10px;
    background: #ffffff;
}

.chat-area-input-form input {
    flex-grow: 1;
    background: #f8fafc;
    border: 1px solid #cbd5e0;
    color: #1e293b;
    border-radius: 8px;
    padding: 12px 16px;
    outline: none;
    font-size: 14px;
    transition: all 0.3s;
}

.chat-area-input-form input:focus {
    border-color: #3f51b5;
    background: #ffffff;
}

.chat-area-input-form button {
    background: #3f51b5;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 0 20px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
}

.chat-area-input-form button:hover {
    background: #303f9f;
}

/* Chat Product Gallery inside Admin chat logs */
.chat-product-gallery {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
}

.chat-product-card {
    width: 130px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.02);
}

.chat-product-image {
    width: 100%;
    height: 80px;
    object-fit: cover;
}

.chat-product-info {
    padding: 6px;
}

.chat-product-name {
    font-size: 11px;
    font-weight: 600;
    color: #1e293b;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.chat-product-price {
    font-size: 11px;
    color: #e53e3e;
    font-weight: bold;
}

.chat-product-btn {
    display: block;
    background: #3f51b5;
    color: white !important;
    text-align: center;
    font-size: 9px;
    padding: 4px;
    border-radius: 4px;
    text-decoration: none;
    margin-top: 4px;
}
</style>
@endsection

@push('scripts')
<script>
    let activeSessionId = null;
    let lastMsgIdAdmin = 0;
    let syncIntervalId = null;

    function loadChat(sessionId) {
        activeSessionId = sessionId;
        
        // Cập nhật class active
        document.querySelectorAll('.chat-session-item').forEach(item => {
            item.classList.remove('active');
            if (item.dataset.sessionId === sessionId) {
                item.classList.add('active');
            }
        });

        // Xóa chấm đỏ báo tin nhắn chưa đọc của session này
        const badge = document.getElementById('badge-' + sessionId);
        if (badge) {
            badge.style.display = 'none';
        }

        // Cập nhật số chưa đọc trên sidebar
        if (window.checkAdminUnreadChat) {
            setTimeout(window.checkAdminUnreadChat, 500);
        }

        // Hiện khung chat, ẩn trang trống
        document.getElementById('chatNoSelection').style.display = 'none';
        const chatArea = document.getElementById('chatArea');
        chatArea.style.display = 'flex';

        // Điền avatar và tên hiện tại
        const sessionItem = document.querySelector(`.chat-session-item[data-session-id="${sessionId}"]`);
        const name = sessionItem.querySelector('.chat-session-name').textContent.trim();
        const avatarChar = sessionItem.querySelector('.chat-session-avatar').textContent.trim();
        document.getElementById('currentChatName').textContent = name;
        document.getElementById('currentAvatar').textContent = avatarChar;

        // Reset last ID và kéo tin nhắn
        lastMsgIdAdmin = 0;
        fetchChatHistory(sessionId);

        // Thiết lập polling cho chat hiện tại
        if (syncIntervalId) {
            clearInterval(syncIntervalId);
        }
        syncIntervalId = setInterval(() => {
            if (activeSessionId) {
                pollActiveChat(activeSessionId);
            }
        }, 3000);
    }

    function fetchChatHistory(sessionId) {
        const messagesDiv = document.getElementById('chatAreaMessages');
        messagesDiv.innerHTML = '<div style="text-align: center; color: #888; padding: 20px;">Đang tải cuộc trò chuyện...</div>';

        fetch(`/admin/chat/${sessionId}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    messagesDiv.innerHTML = '';
                    data.messages.forEach(msg => {
                        appendAdminMessage(msg.message, msg.sender, msg.timestamp, msg.id);
                        if (msg.id > lastMsgIdAdmin) {
                            lastMsgIdAdmin = msg.id;
                        }
                    });
                    messagesDiv.scrollTop = messagesDiv.scrollHeight;
                }
            })
            .catch(err => {
                console.error(err);
                messagesDiv.innerHTML = '<div style="text-align: center; color: red; padding: 20px;">Lỗi tải cuộc trò chuyện.</div>';
            });
    }

    function pollActiveChat(sessionId) {
        fetch(`/admin/chat/${sessionId}`)
            .then(res => res.json())
            .then(data => {
                if (data.success && activeSessionId === sessionId) {
                    data.messages.forEach(msg => {
                        if (msg.id > lastMsgIdAdmin) {
                            appendAdminMessage(msg.message, msg.sender, msg.timestamp, msg.id);
                            lastMsgIdAdmin = msg.id;
                            const messagesDiv = document.getElementById('chatAreaMessages');
                            messagesDiv.scrollTop = messagesDiv.scrollHeight;
                        }
                    });
                }
            })
            .catch(err => console.error(err));
    }

    function appendAdminMessage(content, sender, timestamp, msgId) {
        // Tránh trùng tin nhắn trong DOM
        if (document.querySelector(`[data-admin-msg-id="${msgId}"]`)) {
            return;
        }

        const messagesDiv = document.getElementById('chatAreaMessages');
        const msgBox = document.createElement('div');
        msgBox.className = `admin-msg-box ${sender}`;
        msgBox.setAttribute('data-admin-msg-id', msgId);

        const avatar = document.createElement('div');
        avatar.className = 'admin-msg-avatar';
        if (sender === 'user') {
            const currentName = document.getElementById('currentChatName').textContent.trim();
            avatar.textContent = currentName.charAt(0).toUpperCase();
        } else if (sender === 'admin') {
            avatar.innerHTML = '<i class="fa-solid fa-user-tie"></i>';
        } else {
            avatar.innerHTML = '<i class="fa fa-robot"></i>';
        }

        const contentDiv = document.createElement('div');
        contentDiv.className = 'admin-msg-content';
        
        let labelHtml = '';
        if (sender === 'user') {
            labelHtml = '<span class="message-label" style="font-size: 10px; font-weight: 700; color: #1a237e; margin-bottom: 4px; display: block; text-transform: uppercase; letter-spacing: 0.5px;">Khách hàng</span>';
        } else if (sender === 'bot') {
            labelHtml = '<span class="message-label" style="font-size: 10px; font-weight: 700; color: #b45309; margin-bottom: 4px; display: block; text-transform: uppercase; letter-spacing: 0.5px;">Trợ lý AI</span>';
        } else if (sender === 'admin') {
            labelHtml = '<span class="message-label" style="font-size: 10px; font-weight: 700; color: rgba(255,255,255,0.85); margin-bottom: 4px; display: block; text-transform: uppercase; letter-spacing: 0.5px;">Bạn / Admin</span>';
        }
        
        contentDiv.innerHTML = labelHtml + content;

        const timeSpan = document.createElement('span');
        timeSpan.className = 'admin-msg-time';
        timeSpan.textContent = timestamp;

        contentDiv.appendChild(timeSpan);
        msgBox.appendChild(avatar);
        msgBox.appendChild(contentDiv);
        messagesDiv.appendChild(msgBox);
    }

    // Xử lý gửi tin nhắn từ Admin
    document.getElementById('chatReplyForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const input = document.getElementById('replyInput');
        const text = input.value.trim();
        if (!text || !activeSessionId) return;

        input.value = '';

        fetch(`/admin/chat/${activeSessionId}/reply`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ message: text })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                appendAdminMessage(data.message.message, 'admin', data.message.timestamp, data.message.id);
                if (data.message.id > lastMsgIdAdmin) {
                    lastMsgIdAdmin = data.message.id;
                }
                const messagesDiv = document.getElementById('chatAreaMessages');
                messagesDiv.scrollTop = messagesDiv.scrollHeight;

                // Cập nhật dòng tin nhắn cuối trong danh sách bên trái
                const sessionItem = document.querySelector(`.chat-session-item[data-session-id="${activeSessionId}"]`);
                if (sessionItem) {
                    // Loại bỏ các thẻ HTML để làm sạch tin nhắn hiển thị xem trước
                    const cleanText = text.replace(/<\/?[^>]+(>|$)/g, "");
                    sessionItem.querySelector('.chat-session-last-msg').textContent = 'Bạn: ' + (cleanText.length > 40 ? cleanText.substring(0, 40) + '...' : cleanText);
                }
            }
        })
        .catch(err => console.error(err));
    });
</script>
@endpush
