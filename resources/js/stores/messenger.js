import { defineStore } from 'pinia';
import { ref, computed } from 'vue';

export const useMessengerStore = defineStore('messenger', () => {
    const conversations      = ref([]);
    const activeConversation = ref(null);
    const messages           = ref([]);
    const typingUsers        = ref({});   // { conversationId: [{ user_id, user_name }] }
    const onlineUsers        = ref({});   // { userId: status }
    const notifications      = ref([]);
    const unreadTotal        = ref(0);
    const incomingCall       = ref(null); // { call_uuid, call_type, initiator }
    const activeCall         = ref(null);

    // Conversations triées : épinglées d'abord, puis par last_message_at
    const sortedConversations = computed(() => {
        return [...conversations.value].sort((a, b) => {
            if (a.is_pinned && !b.is_pinned) return -1;
            if (!a.is_pinned && b.is_pinned) return 1;
            return new Date(b.last_message_at || 0) - new Date(a.last_message_at || 0);
        });
    });

    const totalUnread = computed(() =>
        conversations.value.reduce((sum, c) => sum + (c.unread_count || 0), 0)
    );

    function setConversations(list) {
        conversations.value = list;
    }

    function upsertConversation(conv) {
        if (!conv?.id) return;
        const idx = conversations.value.findIndex(c => c.id === conv.id);
        if (idx !== -1) {
            conversations.value[idx] = { ...conversations.value[idx], ...conv };
        } else {
            conversations.value.unshift(conv);
        }
    }

    function upsertConversationFromMessage(message, convPayload, authUserId) {
        if (!convPayload?.id) return;
        if (conversations.value.some(c => c.id === convPayload.id)) return;

        const other = convPayload.type === 'direct'
            ? convPayload.participants?.find(p => p.id !== authUserId)
            : null;

        conversations.value.unshift({
            id:              convPayload.id,
            type:            convPayload.type,
            name:            convPayload.type === 'group' ? (convPayload.name || 'Groupe') : (other?.name || message.sender?.name || 'Inconnu'),
            avatar:          convPayload.type === 'group' ? (convPayload.avatar || '') : (other?.avatar_url || message.sender?.avatar_url || ''),
            description:     convPayload.description ?? null,
            participants:    convPayload.participants || [],
            last_message:    null,
            unread_count:    0,
            last_message_at: convPayload.last_message_at || message.created_at,
            is_muted:        false,
            is_pinned:       false,
            is_archived:     false,
        });
    }

    function setActiveConversation(conv) {
        activeConversation.value = conv;
        if (conv) {
            const idx = conversations.value.findIndex(c => c.id === conv.id);
            if (idx !== -1) conversations.value[idx].unread_count = 0;
        }
    }

    function setMessages(list) {
        messages.value = list;
    }

    function addMessage(message, { authUserId = null } = {}) {
        const isInActiveConversation = activeConversation.value?.id === message.conversation_id;
        let isNewMessage = true;

        if (isInActiveConversation) {
            // Supprimer le message optimiste temporaire (id commence par 'temp-')
            const tempIndex = messages.value.findIndex(m =>
                String(m.id).startsWith('temp-') &&
                m.sender_id === message.sender_id &&
                m.content === message.content
            );
            if (tempIndex !== -1) {
                messages.value.splice(tempIndex, 1);
            }

            const existingIndex = messages.value.findIndex(
                m => m.id === message.id && !String(m.id).startsWith('temp-')
            );

            if (existingIndex !== -1) {
                isNewMessage = false;
                messages.value[existingIndex] = { ...messages.value[existingIndex], ...message };
            } else {
                messages.value.push(message);
            }
        }

        // Mettre à jour last_message dans la conversation
        const idx = conversations.value.findIndex(c => c.id === message.conversation_id);
        if (idx !== -1) {
            const prevLastId = conversations.value[idx].last_message?.id;
            conversations.value[idx].last_message = {
                id:          message.id,
                content:     message.is_deleted ? '🚫 Message supprimé' : (message.display_content || message.content || typeLabel(message.type)),
                sender_name: message.sender?.name,
                created_at:  message.created_at,
                sender_id:   message.sender_id,
            };
            conversations.value[idx].last_message_at = message.created_at;

            if (
                isNewMessage &&
                !isInActiveConversation &&
                prevLastId !== message.id &&
                !message.is_edited &&
                !message.is_deleted &&
                (!authUserId || message.sender_id !== authUserId)
            ) {
                conversations.value[idx].unread_count = (conversations.value[idx].unread_count || 0) + 1;
            }
        }
    }

    function updateMessage(updated) {
        const idx = messages.value.findIndex(m => m.id === updated.id);
        if (idx !== -1) messages.value[idx] = { ...messages.value[idx], ...updated };
    }

    function markMessagesDelivered(conversationId, deliveredAt) {
        messages.value.forEach(m => {
            if (m.conversation_id === conversationId && !m.delivered_at) {
                m.delivered_at = deliveredAt;
            }
        });
    }

    function markMessagesRead(conversationId, userId, readAt) {
        messages.value.forEach(m => {
            if (m.conversation_id === conversationId && m.sender_id !== userId) {
                if (!m.delivered_at) m.delivered_at = readAt;
                if (!m.reads) m.reads = [];
                if (!m.reads.find(r => r.user_id === userId)) {
                    m.reads.push({ user_id: userId, read_at: readAt });
                }
            }
        });
    }

    function setTyping(conversationId, userId, userName, isTyping) {
        if (!typingUsers.value[conversationId]) typingUsers.value[conversationId] = [];
        const list = typingUsers.value[conversationId];
        if (isTyping) {
            if (!list.find(u => u.user_id === userId)) {
                list.push({ user_id: userId, user_name: userName });
            }
        } else {
            typingUsers.value[conversationId] = list.filter(u => u.user_id !== userId);
        }
    }

    function setUserStatus(userId, status) {
        onlineUsers.value[userId] = status;
        // Mettre à jour dans les conversations
        conversations.value.forEach(c => {
            c.participants?.forEach(p => {
                if (p.id === userId) p.status = status;
            });
        });
    }

    function updateUserProfile(data) {
        conversations.value.forEach(c => {
            if (c.participants) {
                c.participants.forEach(p => {
                    if (p.id === data.user_id) {
                        if (data.name) p.name = data.name;
                        if (data.username) p.username = data.username;
                        if (data.avatar_url) p.avatar_url = data.avatar_url;
                        if (data.bio !== undefined) p.bio = data.bio;
                    }
                });
            }
            if (c.type === 'direct') {
                const other = c.participants?.find(p => p.id === data.user_id);
                if (other) {
                    c.name = data.name;
                    if (data.avatar_url) c.avatar = data.avatar_url;
                }
            }
        });
        messages.value.forEach(m => {
            if (m.sender_id === data.user_id && m.sender) {
                if (data.name) m.sender.name = data.name;
                if (data.username) m.sender.username = data.username;
                if (data.avatar_url) m.sender.avatar = data.avatar_url;
            }
        });
    }

    function addNotification(notif) {
        notifications.value.unshift(notif);
        unreadTotal.value++;
    }

    function setIncomingCall(callData) { incomingCall.value = callData; }
    function clearIncomingCall()       { incomingCall.value = null; }
    function setActiveCall(callData)   { activeCall.value = callData; }
    function clearActiveCall()         { activeCall.value = null; }

    function typeLabel(type) {
        return { image:'📷 Photo', video:'🎥 Vidéo', audio:'🎵 Audio', file:'📎 Fichier', sticker:'🎭 Sticker' }[type] || '';
    }

    return {
        conversations, activeConversation, messages, typingUsers,
        onlineUsers, notifications, unreadTotal, incomingCall, activeCall,
        sortedConversations, totalUnread,
        setConversations, upsertConversation, upsertConversationFromMessage,
        setActiveConversation, setMessages,
        addMessage, updateMessage, markMessagesDelivered, markMessagesRead,
        setTyping, setUserStatus, updateUserProfile,
        addNotification, setIncomingCall, clearIncomingCall,
        setActiveCall, clearActiveCall,
    };
});
