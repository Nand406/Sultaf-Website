{{-- ===================== SULTAF AI CHATBOX (VERONIKA STYLE) ===================== --}}
<div>
    {{-- Floating Launcher Button --}}
    <button type="button"
            id="aiChatLauncher"
            onclick="toggleAiChat(true)"
            class="fixed bottom-20 lg:bottom-6 right-4 lg:right-6 z-40 flex items-center gap-2.5 bg-sultaf-maroon hover:bg-sultaf-maroon-dark text-white pl-2 pr-4 py-2 rounded-full shadow-xl border border-sultaf-gold/40 transition-all hover:scale-105 cursor-pointer">
        <div class="relative">
            <img src="{{ asset('assets/sultaf_logo.jpg') }}" alt="Sultaf AI" class="w-9 h-9 rounded-full object-cover border border-sultaf-gold-light">
            <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-emerald-400 border-2 border-sultaf-maroon"></span>
        </div>
        <div class="text-left leading-tight">
            <p class="text-xs font-bold tracking-wide">Tanya Sultaf AI</p>
            <p class="text-[10px] text-sultaf-gold-light">Info Menu &amp; Bahan</p>
        </div>
    </button>

    {{-- Chat Panel --}}
    <div id="aiChatPanel"
         class="fixed bottom-20 lg:bottom-6 right-4 left-4 sm:left-auto sm:w-[400px] z-50 hidden flex-col bg-white rounded-2xl shadow-2xl border border-sultaf-border overflow-hidden"
         style="max-height: min(78vh, 620px);">

        {{-- Header --}}
        <div class="bg-sultaf-maroon-dark bg-sultaf-pattern-dark text-white px-4 py-3.5 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="relative shrink-0">
                    <img src="{{ asset('assets/sultaf_logo.jpg') }}" alt="Sultaf AI" class="w-10 h-10 rounded-full object-cover border border-sultaf-gold-light">
                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-400 border-2 border-sultaf-maroon-dark"></span>
                </div>
                <div class="min-w-0">
                    <p class="font-serif text-base font-bold leading-tight truncate">Sultaf Assistant</p>
                    <p class="text-[11px] text-sultaf-gold-light truncate">Tanya bahan, kepedasan &amp; rekomendasi</p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button"
                        onclick="resetAiChat()"
                        title="Mulai Ulang Chat"
                        class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white/80 hover:text-white transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>
                    </svg>
                </button>
                <button type="button"
                        onclick="toggleAiChat(false)"
                        title="Tutup Chat"
                        class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white/80 hover:text-white transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M18 6L6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Selected Menu Context Banner --}}
        <div id="aiMenuContextBar" class="hidden bg-sultaf-warning-soft border-b border-sultaf-gold/30 px-4 py-2 flex items-center justify-between gap-2 shrink-0">
            <div class="min-w-0">
                <p class="text-[10px] uppercase tracking-wider font-bold text-sultaf-maroon-dark">Topik Menu Aktif</p>
                <p id="aiSelectedMenuLabel" class="text-xs font-semibold text-sultaf-ink truncate"></p>
            </div>
            <button type="button"
                    onclick="clearSelectedMenu()"
                    class="text-[11px] font-semibold text-sultaf-maroon hover:underline shrink-0">
                Ganti / Umum
            </button>
        </div>

        {{-- Messages Area --}}
        <div id="aiMessagesArea" class="flex-1 overflow-y-auto p-4 space-y-3 bg-sultaf-cream/40"></div>

        {{-- Shortcut Questions --}}
        <div class="px-3.5 py-2.5 bg-white border-t border-sultaf-border/70 shrink-0">
            <p id="aiShortcutHeading" class="text-[11px] font-semibold text-sultaf-muted mb-2">
                Pertanyaan yang sering ditanyakan:
            </p>
            <div id="aiShortcutsList" class="flex flex-wrap gap-1.5"></div>
        </div>

        {{-- Input Form --}}
        <form id="aiChatForm" class="p-3 bg-white border-t border-sultaf-border flex items-center gap-2 shrink-0">
            <input type="text"
                   id="aiChatInput"
                   maxlength="500"
                   placeholder="Ketik pertanyaan seputar menu..."
                   autocomplete="off"
                   class="flex-1 text-sm border border-sultaf-border rounded-xl px-3.5 py-2.5 bg-sultaf-cream/30 focus:outline-none focus:border-sultaf-maroon">
            <button type="submit"
                    id="aiChatSendBtn"
                    class="w-10 h-10 rounded-xl bg-sultaf-maroon hover:bg-sultaf-maroon-dark text-white flex items-center justify-center shrink-0 transition-colors disabled:opacity-50">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/>
                </svg>
            </button>
        </form>
    </div>
</div>

<script>
    (function () {
        const chatEndpoint = "{{ route('menu.assistant.chat') }}";
        const csrfToken = "{{ csrf_token() }}";

        const launcher = document.getElementById('aiChatLauncher');
        const panel = document.getElementById('aiChatPanel');
        const messagesArea = document.getElementById('aiMessagesArea');
        const contextBar = document.getElementById('aiMenuContextBar');
        const selectedMenuLabel = document.getElementById('aiSelectedMenuLabel');
        const shortcutHeading = document.getElementById('aiShortcutHeading');
        const shortcutsList = document.getElementById('aiShortcutsList');
        const chatForm = document.getElementById('aiChatForm');
        const chatInput = document.getElementById('aiChatInput');
        const sendBtn = document.getElementById('aiChatSendBtn');

        let selectedMenu = null;
        let chatHistory = [];
        let isSending = false;

        const GENERAL_SHORTCUTS = [
            { label: '⭐ Menu best seller?', prompt: 'Menu favorit atau best seller di Restoran Sultaf apa saja?' },
            { label: '🌶️ Menu tidak pedas?', prompt: 'Menu makanan apa saja di Sultaf yang tidak pedas?' },
            { label: '🥤 Rekomendasi minuman?', prompt: 'Rekomendasi minuman dan dessert khas di Sultaf apa saja?' },
            { label: '🕌 Info halal & cara pesan?', prompt: 'Apakah semua menu di Sultaf halal, dan bagaimana cara memesannya?' },
        ];

        function getMenuShortcuts(menuName) {
            return [
                { label: '🌶️ Apakah ini pedas?', prompt: `Apakah ${menuName} ini pedas? Jelaskan tingkat kepedasannya.` },
                { label: '🥘 Bahan-bahan apa saja?', prompt: `Apa saja bahan-bahan dan bumbu utama yang digunakan pada ${menuName}?` },
                { label: '🍽️ Rasa & cocok untuk siapa?', prompt: `Seperti apa cita rasa ${menuName} dan cocok dipesan untuk siapa?` },
                { label: '🥤 Pasangan minuman?', prompt: `Minuman apa yang paling cocok dipadukan dengan ${menuName}?` },
            ];
        }

        function renderShortcuts() {
            const items = selectedMenu
                ? getMenuShortcuts(selectedMenu.name)
                : GENERAL_SHORTCUTS;

            shortcutHeading.textContent = selectedMenu
                ? `Tanya cepat tentang ${selectedMenu.name}:`
                : 'Pertanyaan yang sering ditanyakan:';

            shortcutsList.innerHTML = '';
            items.forEach((item) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = item.label;
                btn.className = 'text-xs font-medium px-2.5 py-1.5 rounded-full border border-sultaf-maroon/25 bg-sultaf-cream/70 text-sultaf-maroon hover:bg-sultaf-maroon hover:text-white transition-colors text-left cursor-pointer';
                btn.addEventListener('click', () => sendMessage(item.prompt));
                shortcutsList.appendChild(btn);
            });
        }

        function appendBubble(role, text) {
            const wrapper = document.createElement('div');
            wrapper.className = role === 'user'
                ? 'flex justify-end'
                : 'flex justify-start items-end gap-2';

            if (role !== 'user') {
                const avatar = document.createElement('img');
                avatar.src = "{{ asset('assets/sultaf_logo.jpg') }}";
                avatar.alt = 'AI';
                avatar.className = 'w-6 h-6 rounded-full object-cover shrink-0 border border-sultaf-border';
                wrapper.appendChild(avatar);
            }

            const bubble = document.createElement('div');
            bubble.className = role === 'user'
                ? 'max-w-[82%] bg-sultaf-maroon text-white text-xs sm:text-sm px-3.5 py-2.5 rounded-2xl rounded-br-sm shadow-xs whitespace-pre-line leading-relaxed'
                : 'max-w-[82%] bg-white border border-sultaf-border/80 text-sultaf-ink text-xs sm:text-sm px-3.5 py-2.5 rounded-2xl rounded-bl-sm shadow-xs whitespace-pre-line leading-relaxed';
            bubble.textContent = text;

            wrapper.appendChild(bubble);
            messagesArea.appendChild(wrapper);
            messagesArea.scrollTop = messagesArea.scrollHeight;
        }

        function showTypingIndicator() {
            const wrapper = document.createElement('div');
            wrapper.id = 'aiTypingIndicator';
            wrapper.className = 'flex justify-start items-end gap-2';

            const avatar = document.createElement('img');
            avatar.src = "{{ asset('assets/sultaf_logo.jpg') }}";
            avatar.alt = 'AI';
            avatar.className = 'w-6 h-6 rounded-full object-cover shrink-0 border border-sultaf-border';

            const bubble = document.createElement('div');
            bubble.className = 'bg-white border border-sultaf-border/80 text-sultaf-muted text-xs px-3.5 py-2.5 rounded-2xl rounded-bl-sm italic';
            bubble.textContent = 'Sultaf AI sedang mengetik...';

            wrapper.appendChild(avatar);
            wrapper.appendChild(bubble);
            messagesArea.appendChild(wrapper);
            messagesArea.scrollTop = messagesArea.scrollHeight;
        }

        function removeTypingIndicator() {
            const el = document.getElementById('aiTypingIndicator');
            if (el) el.remove();
        }

        function initGreeting() {
            messagesArea.innerHTML = '';
            appendBubble(
                'model',
                'Halo! Saya Sultaf Assistant 👋\nKlik nama menu di halaman ini atau pilih pertanyaan cepat di bawah untuk menanyakan tingkat kepedasan, bahan-bahan, maupun rekomendasi menu.'
            );
            renderShortcuts();
        }

        window.toggleAiChat = function (open) {
            if (open) {
                panel.classList.remove('hidden');
                panel.classList.add('flex');
                launcher.classList.add('hidden');
                setTimeout(() => chatInput.focus(), 100);
            } else {
                panel.classList.add('hidden');
                panel.classList.remove('flex');
                launcher.classList.remove('hidden');
            }
        };

        window.openMenuAssistantFor = function (menuId, menuName, price, category) {
            const isNewMenu = !selectedMenu || selectedMenu.id !== menuId;
            selectedMenu = { id: menuId, name: menuName, price: price, category: category };

            selectedMenuLabel.textContent = `${menuName} (Rp ${Math.round(price).toLocaleString('id-ID')})`;
            contextBar.classList.remove('hidden');
            renderShortcuts();
            window.toggleAiChat(true);

            if (isNewMenu) {
                appendBubble(
                    'model',
                    `Kamu memilih menu "${menuName}". Pilih pertanyaan cepat di bawah atau ketik pertanyaanmu tentang menu ini!`
                );
            }
        };

        window.clearSelectedMenu = function () {
            selectedMenu = null;
            contextBar.classList.add('hidden');
            selectedMenuLabel.textContent = '';
            renderShortcuts();
        };

        window.resetAiChat = function () {
            chatHistory = [];
            window.clearSelectedMenu();
            initGreeting();
        };

        async function sendMessage(text) {
            const trimmed = (text || '').trim();
            if (!trimmed || isSending) return;

            isSending = true;
            sendBtn.disabled = true;
            chatInput.value = '';

            appendBubble('user', trimmed);
            showTypingIndicator();

            const historyToSend = chatHistory.slice(-8);

            try {
                const response = await fetch(chatEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        message: trimmed,
                        menu_id: selectedMenu ? selectedMenu.id : null,
                        history: historyToSend,
                    }),
                });

                const data = await response.json().catch(() => ({}));
                removeTypingIndicator();

                const replyText = response.ok
                    ? (data.reply || 'Maaf, saya tidak menerima jawaban dari AI.')
                    : (data.message || 'Maaf, terjadi kendala saat menghubungi asisten AI.');

                appendBubble('model', replyText);

                if (response.ok) {
                    chatHistory.push({ role: 'user', text: trimmed });
                    chatHistory.push({ role: 'model', text: replyText });
                }
            } catch (err) {
                removeTypingIndicator();
                appendBubble('model', 'Maaf, gagal terhubung ke server. Periksa koneksi internet kamu.');
            } finally {
                isSending = false;
                sendBtn.disabled = false;
                chatInput.focus();
            }
        }

        chatForm.addEventListener('submit', function (e) {
            e.preventDefault();
            sendMessage(chatInput.value);
        });

        initGreeting();
    })();
</script>
