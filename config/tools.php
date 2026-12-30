<?php

/*
 * System tools (Database Backup, Migrate Specific) in Profile Settings.
 * They open only after the tools password is entered, for the minutes below.
 *
 * Set the password as a bcrypt hash, never as plain text:
 *   php artisan tinker --execute="echo bcrypt('your-password');"
 * then put the result in .env in single quotes: TOOLS_PASSWORD_HASH='$2y$...' (the hash has $ signs).
 * Run "php artisan config:clear" after changing it on a server with a cached config.
 */
return [
    'password_hash' => env('TOOLS_PASSWORD_HASH'),

    'unlock_minutes' => (int) env('TOOLS_UNLOCK_MINUTES', 30),
];
