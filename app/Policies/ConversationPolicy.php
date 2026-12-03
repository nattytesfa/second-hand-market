<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    /**
     * Reading a conversation is limited to its two participants. Message
     * history is never exposed to unrelated authenticated users.
     */
    public function view(User $user, Conversation $conversation): bool
    {
        return $user->isActive() && $conversation->isParticipant($user);
    }

    /**
     * Sending requires participation plus a verified phone, matching the
     * verification requirement for starting a conversation.
     */
    public function sendMessage(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation) && $user->isPhoneVerified();
    }

    /**
     * Opening a conversation marks received messages read. Only participants
     * pass, and the model method further excludes their own messages.
     */
    public function markRead(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }

    /**
     * Reporting a conversation is restricted to its participants.
     */
    public function report(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }
}
