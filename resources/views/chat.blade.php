<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Laravel Reverb Chat</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">

<div class="w-full max-w-2xl bg-white rounded-2xl shadow-lg flex flex-col"
     style="height: 600px;"
     x-data="chatApp()"
     x-init="init()">

    {{-- Header --}}
    <div class="bg-indigo-600 text-white px-6 py-4 rounded-t-2xl flex items-center gap-3">
        <div class="w-3 h-3 bg-green-400 rounded-full animate-pulse"></div>
        <h1 class="text-xl font-semibold">Reverb Live Chat</h1>
    </div>

    {{-- Name entry overlay --}}
    <div x-show="!senderName"
         class="flex-1 flex flex-col items-center justify-center gap-4 p-8">
        <p class="text-gray-600 text-lg">Enter your display name to start chatting</p>
        <div class="flex gap-2 w-full max-w-sm">
            <input type="text"
                   x-model="nameInput"
                   @keydown.enter="setName()"
                   placeholder="Your name…"
                   class="flex-1 border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-400">
            <button @click="setName()"
                    class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                Join
            </button>
        </div>
    </div>

    {{-- Chat area (visible once name is set) --}}
    <template x-if="senderName">
        <div class="flex flex-col flex-1 overflow-hidden">
            {{-- Messages list --}}
            <div class="flex-1 overflow-y-auto p-4 space-y-3" x-ref="messageList">
                @foreach ($messages as $msg)
                <div class="flex flex-col"
                     :class="'{{ $msg->sender }}' === senderName ? 'items-end' : 'items-start'">
                    <span class="text-xs text-gray-400 mb-1">{{ $msg->sender }}</span>
                    <div class="max-w-xs px-4 py-2 rounded-2xl text-sm"
                         :class="'{{ $msg->sender }}' === senderName
                                 ? 'bg-indigo-600 text-white rounded-br-none'
                                 : 'bg-gray-200 text-gray-800 rounded-bl-none'">
                        {{ $msg->content }}
                    </div>
                </div>
                @endforeach

                {{-- Dynamic messages appended by Alpine --}}
                <template x-for="msg in messages" :key="msg.id">
                    <div class="flex flex-col"
                         :class="msg.sender === senderName ? 'items-end' : 'items-start'">
                        <span class="text-xs text-gray-400 mb-1" x-text="msg.sender"></span>
                        <div class="max-w-xs px-4 py-2 rounded-2xl text-sm"
                             :class="msg.sender === senderName
                                     ? 'bg-indigo-600 text-white rounded-br-none'
                                     : 'bg-gray-200 text-gray-800 rounded-bl-none'"
                             x-text="msg.content">
                        </div>
                    </div>
                </template>
            </div>

            {{-- Input bar --}}
            <div class="border-t border-gray-200 p-4 flex gap-2">
                <input type="text"
                       x-model="newMessage"
                       @keydown.enter="sendMessage()"
                       placeholder="Type a message…"
                       class="flex-1 border border-gray-300 rounded-full px-4 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-400 text-sm">
                <button @click="sendMessage()"
                        :disabled="!newMessage.trim()"
                        class="bg-indigo-600 text-white px-5 py-2 rounded-full hover:bg-indigo-700 transition disabled:opacity-50 disabled:cursor-not-allowed text-sm font-medium">
                    Send
                </button>
            </div>
        </div>
    </template>

</div>

<script>
function chatApp() {
    return {
        senderName: localStorage.getItem('chatName') || '',
        nameInput: '',
        newMessage: '',
        messages: [],

        setName() {
            const name = this.nameInput.trim();
            if (!name) return;
            this.senderName = name;
            localStorage.setItem('chatName', name);
        },

        async sendMessage() {
            const content = this.newMessage.trim();
            if (!content) return;

            this.newMessage = '';

            await fetch('/messages', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ sender: this.senderName, content }),
            });
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const list = this.$refs.messageList;
                if (list) list.scrollTop = list.scrollHeight;
            });
        },

        init() {
            this.scrollToBottom();

            window.Echo.channel('chat')
                .listen('.message.sent', (e) => {
                    this.messages.push(e.message);
                    this.scrollToBottom();
                });
        },
    };
}
</script>
</body>
</html>
