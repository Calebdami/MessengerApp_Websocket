import { onUnmounted } from 'vue';
import axios from 'axios';
import { useMessengerStore } from '@/stores/messenger.js';

export function useRealtime(authUserId) {
    const store    = useMessengerStore();
    const channels = new Map();

    function acknowledgeIncomingMessage(message) {
        if (!message || message.sender_id === authUserId) return;

        const isViewingConversation =
            store.activeConversation?.id === message.conversation_id &&
            !document.hidden;

        if (isViewingConversation) {
            axios.post(`/conversations/${message.conversation_id}/messages/read`).catch(() => {});
        } else if (!message.delivered_at) {
            axios.post(`/conversations/${message.conversation_id}/messages/delivered`).catch(() => {});
        }
    }

    /** Abonnement au canal de présence natif (statuts online/offline automatiques) */
    function subscribePresence() {
        if (!window.Echo || channels.has('presence')) return;
        const ch = window.Echo.join('presence');

        ch.here((users) => {
            users.forEach(u => store.setUserStatus(u.id, 'online'));
        })
        .joining((user) => {
            store.setUserStatus(user.id, 'online');
        })
        .leaving((user) => {
            store.setUserStatus(user.id, 'offline');
        })
        .listen('.user.status', (e) => {
            store.setUserStatus(e.user_id, e.status);
        })
        .listen('.user.updated', (e) => {
            store.updateUserProfile(e);
        });

        channels.set('presence', ch);
    }

    /** Abonnement aux notifications personnelles et aux nouvelles conversations */
    function subscribeNotifications(userId) {
        if (!window.Echo || channels.has(`notifications.${userId}`)) return;
        const ch = window.Echo.private(`notifications.${userId}`);

        ch.notification((e) => {
            store.addNotification(e);
            window.dispatchEvent(new CustomEvent('messenger:notification', { detail: e }));
        });

        ch.listen('.conversation.created', (e) => {
            if (!e.conversation) return;
            store.upsertConversation(e.conversation);
            subscribeConversation(e.conversation.id);
        });

        ch.listen('.message.sent', (e) => {
            if (!e.message) return;

            if (e.conversation) {
                store.upsertConversationFromMessage(e.message, e.conversation, authUserId);
            }

            const convId = e.message.conversation_id;
            const alreadySubscribedToConv = channels.has(`conv.${convId}`);
            if (!alreadySubscribedToConv) {
                store.addMessage(e.message, { authUserId });
                store.setTyping(convId, e.message.sender_id, '', false);
                acknowledgeIncomingMessage(e.message);
                subscribeConversation(convId);
            }
        });

        channels.set(`notifications.${userId}`, ch);
    }

    /** Abonnement à une conversation */
    function subscribeConversation(conversationId) {
        if (!window.Echo || channels.has(`conv.${conversationId}`)) return;

        const ch = window.Echo.private(`conversation.${conversationId}`);

        ch.listen('.message.sent', (e) => {
            if (!e.message) return;
            if (e.conversation) {
                store.upsertConversationFromMessage(e.message, e.conversation, authUserId);
            }
            store.addMessage(e.message, { authUserId });
            store.setTyping(conversationId, e.message.sender_id, '', false);
            acknowledgeIncomingMessage(e.message);
        });

        const handleTyping = (e) => {
            if (e.user_id === authUserId) return;
            store.setTyping(conversationId, e.user_id, e.user_name, e.is_typing);
            // Auto-stop après 5s
            if (e.is_typing) {
                setTimeout(() => store.setTyping(conversationId, e.user_id, '', false), 5000);
            }
        };

        ch.listen('.user.typing', handleTyping);
        ch.listenForWhisper('typing', handleTyping);

        ch.listen('.message.delivered', (e) => {
            if (e.user_id === authUserId) return;
            store.markMessagesDelivered(conversationId, e.delivered_at);
        });

        ch.listen('.message.read', (e) => {
            if (e.user_id === authUserId) return;
            store.markMessagesRead(conversationId, e.user_id, e.read_at);
        });

        ch.listen('.call.signal', (e) => {
            if (e.initiated_by !== authUserId && e.call_status === 'ringing') {
                store.setIncomingCall(e);
            } else if (e.call_status === 'ended' || e.call_status === 'declined') {
                store.clearIncomingCall();
                store.clearActiveCall();
            }
        });

        channels.set(`conv.${conversationId}`, ch);
    }

    function unsubscribeConversation(conversationId) {
        const key = `conv.${conversationId}`;
        if (window.Echo && channels.has(key)) {
            window.Echo.leave(`conversation.${conversationId}`);
            channels.delete(key);
        }
    }

    function unsubscribeAll() {
        if (!window.Echo) return;
        channels.forEach((_, key) => {
            if (key.startsWith('conv.')) {
                window.Echo.leave(`conversation.${key.slice(5)}`);
            } else if (key === 'presence') {
                window.Echo.leave('presence');
            } else if (key.startsWith('notifications.')) {
                window.Echo.leave(key);
            }
        });
        channels.clear();
    }

    onUnmounted(unsubscribeAll);

    return { subscribePresence, subscribeNotifications, subscribeConversation, unsubscribeConversation, unsubscribeAll };
}
