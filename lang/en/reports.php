<?php

return [
    'title' => 'Report',
    'eyebrow' => 'Help keep the marketplace safe',

    'item' => [
        'action' => 'Report this listing',
        'heading' => 'Report this listing',
        'body' => 'Tell us what is wrong with this listing. Reports are reviewed by moderators.',
    ],

    'user' => [
        'action' => 'Report this user',
        'heading' => 'Report this user',
        'body' => 'Tell us why this user should be reviewed. Your report is private.',
    ],

    'conversation' => [
        'action' => 'Report this conversation',
        'heading' => 'Report this conversation',
        'body' => 'Only you and the other participant can see this conversation. Tell us what happened.',
    ],

    'fields' => [
        'reason' => 'Reason',
        'reason_placeholder' => 'Choose a reason',
        'description' => 'Details (optional)',
        'description_placeholder' => 'Tell us what happened…',
    ],

    'submit' => 'Submit report',

    'reasons' => [
        'scam' => 'Suspected scam',
        'incorrect_information' => 'Incorrect information',
        'prohibited_item' => 'Prohibited item',
        'misleading_price' => 'Misleading price',
        'harassment' => 'Harassment',
        'impersonation' => 'Impersonation',
        'spam' => 'Spam',
        'inappropriate_content' => 'Inappropriate content',
        'other' => 'Other',
    ],

    'messages' => [
        'submitted' => 'Thank you. Your report has been sent for review.',
        'already_submitted' => 'You have already reported this for the same reason.',
    ],

    'validation' => [
        'reason_required' => 'Please choose a reason for the report.',
        'reason_invalid' => 'The selected reason is not valid for this report.',
        'description_max' => 'The details may not be longer than 1000 characters.',
        'target_prohibited' => 'You cannot change the target of this report.',
        'reporter_prohibited' => 'You cannot report on behalf of another user.',
        'status_prohibited' => 'You cannot set the report status.',
    ],

    'meta' => [
        'title' => 'Report · Adama Second-Hand Market',
    ],
];
