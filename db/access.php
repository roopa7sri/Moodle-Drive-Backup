<?php

defined('MOODLE_INTERNAL') || die();

$capabilities = [

    'local/gdrivebackup:use' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'manager' => CAP_ALLOW,
            'admin' => CAP_ALLOW
        ]
    ],

    'local/gdrivebackup:configure' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'manager' => CAP_ALLOW,
            'admin' => CAP_ALLOW
        ]
    ]
];
