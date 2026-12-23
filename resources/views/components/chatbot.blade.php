<div x-data="{
    open: false,
    sending: false,
    input: '',
    messages: [],

    toggleChat() {
        this.open = !this.open;
        if (this.open) {
            this.$nextTick(() => this.scrollToBottom());
        }
    },

    async sendMessage() {
        const text = this.input.trim();
        if (!text || this.sending) return;

        this.input = '';
        this.sending = true;

        const tempId = 'temp-' + Date.now();
        this.messages.push({ id: tempId, sender: 'user', message: text, created_at: '' });
        this.$nextTick(() => this.scrollToBottom());

        const csrfToken = document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}';

        try {
            const res = await fetch('{{ url('/chatbot') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ message: text })
            });

            if (res.ok) {
                const data = await res.json();
                const idx = this.messages.findIndex(m => m.id === tempId);
                if (idx !== -1) this.messages[idx] = data.user_message;
                this.messages.push(data.bot_message);
            } else {
                const errData = await res.json().catch(() => ({}));
                this.messages.push({
                    id: 'err-' + Date.now(),
                    sender: 'bot',
                    message: errData.message || 'Gagal memproses pesan (Kode: ' + res.status + ').',
                    created_at: ''
                });
            }
        } catch (e) {
            this.messages.push({
                id: 'err-' + Date.now(),
                sender: 'bot',
                message: 'Koneksi ke server terputus. Silakan coba lagi.',
                created_at: ''
            });
        } finally {
            this.sending = false;
            this.$nextTick(() => this.scrollToBottom());
        }
    },

    scrollToBottom() {
        const box = this.$refs.chatBox;
        if (box) box.scrollTop = box.scrollHeight;
    }
}" style="position: fixed; bottom: 24px; right: 24px; z-index: 50;">

    <!-- Jendela Pop-Up Chat -->
    <div x-show="open" x-cloak x-transition
        style="position: absolute; bottom: 72px; right: 0; width: 350px; height: 460px; background-color: #FBC47C; border: 1.5px solid #EE5A08; border-radius: 24px; box-shadow: 0 10px 28px rgba(238, 90, 8, 0.22); overflow: hidden;">

        <div style="width: 100%; height: 100%; display: flex; flex-direction: column; padding: 16px; box-sizing: border-box;">
            <!-- Area Gelembung Pesan (Scrollable di Tengah) -->
            <div x-ref="chatBox" style="flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 6px 4px 12px 4px; display: flex; flex-direction: column; gap: 12px; font-size: 12px;">
                <!-- Sapaan Awal Bot -->
                <div style="display: flex; justify-content: flex-start; flex-shrink: 0;">
                    <div style="position: relative; width: fit-content; max-width: 82%; background-color: #EE5A08; color: #FFFDF7; padding: 8px 14px; border-radius: 18px; line-height: 1.4;">
                        <span>Halo! Apa ada yang bisa kubantu hari ini?</span>
                        <svg style="position: absolute; bottom: -5px; left: 10px; width: 12px; height: 9px; color: #EE5A08;" viewBox="0 0 14 10" fill="currentColor">
                            <path d="M3 0 L0 10 L12 2 Z" />
                        </svg>
                    </div>
                </div>

                <!-- Balasan Chat Sesi Ini -->
                <template x-for="msg in messages" :key="msg.id">
                    <div :style="msg.sender === 'user' ? 'display: flex; justify-content: flex-end; flex-shrink: 0;' : 'display: flex; justify-content: flex-start; flex-shrink: 0;'">
                        <div :style="msg.sender === 'user'
                            ? 'position: relative; width: fit-content; max-width: 82%; background-color: #FFFDF7; color: #EE5A08; padding: 8px 14px; border-radius: 18px; line-height: 1.4; word-break: break-word;'
                            : 'position: relative; width: fit-content; max-width: 82%; background-color: #EE5A08; color: #FFFDF7; padding: 8px 14px; border-radius: 18px; line-height: 1.4; word-break: break-word;'">
                            <span style="white-space: pre-line;" x-text="msg.message"></span>

                            <!-- Ekor Gelembung Kiri (Bot) -->
                            <template x-if="msg.sender !== 'user'">
                                <svg style="position: absolute; bottom: -5px; left: 10px; width: 12px; height: 9px; color: #EE5A08;" viewBox="0 0 14 10" fill="currentColor">
                                    <path d="M3 0 L0 10 L12 2 Z" />
                                </svg>
                            </template>

                            <!-- Ekor Gelembung Kanan (User) -->
                            <template x-if="msg.sender === 'user'">
                                <svg style="position: absolute; bottom: -5px; right: 10px; width: 12px; height: 9px; color: #FFFDF7;" viewBox="0 0 14 10" fill="currentColor">
                                    <path d="M11 0 L14 10 L2 2 Z" />
                                </svg>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Bar Input & Tombol KIRIM (Terkunci di Bawah) -->
            <form @submit.prevent="sendMessage()" style="margin-top: auto; padding-top: 8px; display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                <input type="text" x-model="input" placeholder="Tulis disini"
                    style="flex: 1; background-color: #FFFDF7; color: #EE5A08; border-radius: 9999px; padding: 10px 18px; font-size: 12px; font-weight: 500; outline: none; border: none;">
                <button type="submit" :disabled="sending"
                    style="background-color: #EE5A08; color: #FFFFFF; border-radius: 9999px; padding: 10px 20px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; cursor: pointer; border: none; flex-shrink: 0;">
                    KIRIM
                </button>
            </form>
        </div>
    </div>

    <!-- Tombol Bulat Melayang di Pojok Kanan Bawah -->
    <button type="button" @click="toggleChat()" title="Asisten Toko Jati Jajar"
        style="width: 56px; height: 56px; border-radius: 9999px; background-color: #FBC47C; border: 2px solid #EE5A08; box-shadow: 0 6px 16px rgba(238, 90, 8, 0.25); display: flex; align-items: center; justify-content: center; cursor: pointer;">
        <svg style="width: 28px; height: 28px; color: #EE5A08;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
        </svg>
    </button>
</div>
