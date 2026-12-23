<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('mcp:token {email} {--abilities=orders:read}', function (string $email) {
    $user = User::where('email', $email)->firstOrFail();
    $abilities = explode(',', $this->option('abilities'));
    $token = $user->createToken('mcp '.implode(' ', $abilities), $abilities);

    $this->line($token->plainTextToken);
    $this->comment('Shown once. Abilities: '.implode(', ', $abilities));
})->purpose('Create an MCP token for a user');
