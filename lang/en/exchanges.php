<?php

return [
    'page' => [
        'title' => 'Exchanges',
        'eyebrow' => 'Swap items',
        'heading' => 'Exchange offers',
        'subtitle' => 'Propose item swaps, track offers you sent or received, and respond when someone wants to trade.',
    ],
    'tabs' => [
        'received' => 'Received',
        'sent' => 'Sent',
    ],
    'fields' => [
        'status' => 'Status',
        'your_item' => 'Your item to offer',
        'your_item_placeholder' => 'Select one of your active listings',
        'message' => 'Message (optional)',
        'message_placeholder' => 'Add a short note about the swap...',
    ],
    'filters' => [
        'all_statuses' => 'All statuses',
    ],
    'actions' => [
        'filter' => 'Filter',
        'send_offer' => 'Send exchange offer',
        'accept' => 'Accept',
        'decline' => 'Decline',
        'cancel' => 'Cancel offer',
    ],
    'status' => [
        'pending' => 'Pending',
    'accepted' => 'Accepted',
        'declined' => 'Declined',
        'cancelled' => 'Cancelled',
    ],
    'labels' => [
        'from' => 'From',
        'to' => 'To',
        'user' => 'User',
        'their_item_wanted' => 'Item they want',
        'item_offered' => 'Item offered',
        'message' => 'Message',
        'deleted_item' => 'Listing unavailable',
        'responded_at' => 'Updated :time',
    ],
    'item' => [
        'title' => 'Swap instead of buy',
        'body' => 'Offer one of your active listings in exchange for this item.',
        'propose' => 'Propose an exchange',
        'view_offers' => 'View offers',
        'pending_for' => 'You already offered ":item" for this listing.',
        'your_item' => 'your item',
        'no_items' => 'You need an active listing before you can propose an exchange.',
    ],
    'empty' => [
        'title' => 'No exchange offers yet',
        'sent' => 'Offers you send will appear here.',
        'received' => 'When someone proposes a swap for your listing, it will appear here.',
    ],
    'inbox' => [
        'sent' => ':name proposed to exchange :offered for :requested.',
        'accepted' => 'Your exchange offer between :offered and :requested was accepted. Both items were marked as sold.',
        'admin_cancelled' => 'The administration cancelled the exchange offer between :offered and :requested.',
    ],
    'dashboard' => [
        'sent_pending' => 'Sent pending: :count',
        'received_pending' => 'Pending offers received',
    ],
    'messages' => [
        'sent' => 'Exchange offer sent.',
        'accepted' => 'Exchange offer accepted. Both items were marked as sold.',
        'declined' => 'Exchange offer declined.',
        'cancelled' => 'Exchange offer cancelled.',
        'item_not_available' => 'This listing is no longer available for exchange.',
        'own_item' => 'You cannot propose an exchange for your own listing.',
        'offered_item_invalid' => 'Please select one of your active listings to offer.',
        'offered_item_not_available' => 'The item you offered is no longer available.',
        'already_pending' => 'You already have a pending exchange offer for this item pair.',
        'not_pending' => 'This exchange offer is no longer pending.',
        'items_no_longer_available' => 'One of the items is no longer available for exchange.',
    ],
];
