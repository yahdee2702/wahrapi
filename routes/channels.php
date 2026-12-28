<?php

use App\Models\WhatsappSession;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('users.{userId}', function ($user, $userId) {
    return (string) $user->id === (string) $userId;
});

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('whatsapp.{sessionName}', function ($user, $sessionName) {
    return WhatsappSession::where('session_name', $sessionName)
        ->where('user_id', $user->id)
        ->exists();
});
