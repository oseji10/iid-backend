<?php

/*
| Every permission a role can hold, grouped the way the Roles page shows them.
| Routes check these keys with the `permission:` middleware, so a new key does
| nothing until a route in routes/api.php uses it.
|
| Everyone signed in can see the company list; the other records refer to it.
*/

return [
    [
        'group' => 'Companies',
        'description' => 'Everyone signed in can see the company list and Schedule II returns.',
        'permissions' => [
            'companies.manage' => 'Add companies and assign file numbers',
        ],
    ],
    [
        'group' => 'Central Data Bank',
        'permissions' => [
            'items.view' => 'View and search items',
            'items.manage' => 'Add items',
            'items.approve' => 'Approve Items'
        ],
    ],
    [
        'group' => 'Inspection extracts',
        'permissions' => [
            'extracts.view' => 'View extracts',
            'extracts.manage' => 'Create extracts, departments and officers',
        ],
    ],
    [
        'group' => 'Asset schedules',
        'permissions' => [
            'asset-schedules.view' => 'View and download',
            'asset-schedules.manage' => 'Create and edit',
            'asset-schedules.delete' => 'Delete',
        ],
    ],
    [
        'group' => 'Evaluations',
        'permissions' => [
            'evaluations.view' => 'View',
            'evaluations.manage' => 'Create, edit and push to final briefs',
            'evaluations.delete' => 'Delete',
        ],
    ],
    [
        'group' => 'Final briefs',
        'permissions' => [
            'final-briefs.view' => 'View and download',
            'final-briefs.manage' => 'Create and edit',
            'final-briefs.delete' => 'Delete',
        ],
    ],
    [
        'group' => 'Certificates and letters',
        'permissions' => [
            'certificates.view' => 'View and download',
            'certificates.manage' => 'Issue and edit',
        ],
    ],
    [
        'group' => 'Users',
        'description' => 'They can only give roles that hold no more permissions than their own.',
        'permissions' => [
            'users.manage' => 'Add, edit, delete and assign roles',
        ],
    ],
];
