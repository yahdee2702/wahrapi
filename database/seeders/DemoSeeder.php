<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        // Fictional local-only data; no WhatsApp connection, OTP, or downloadable file is created.
        $user = User::firstOrCreate(
            ['phone' => '6280000000001'],
            ['name' => 'Mahasiswa Demo'],
        );

        $session = $user->whatsappSessions()->firstOrCreate(
            ['session_name' => 'demo-'.$user->id],
            ['status' => 'disconnected'],
        );

        $course = $user->courses()->firstOrCreate(['name' => 'Pemrograman Web']);

        $chat = $user->chats()->firstOrCreate(
            ['whatsapp_session_id' => $session->id, 'whatsapp_id' => 'demo-group@g.us'],
            ['course_id' => $course->id, 'name' => 'Kelas Pemrograman Web (Demo)', 'type' => 'group', 'is_tracked' => true],
        );

        $message = $user->messages()->firstOrCreate(
            ['chat_id' => $chat->id, 'whatsapp_id' => 'demo-message-1'],
            [
                'sender_id' => 'demo-sender@c.us',
                'sender_name' => 'Dosen Demo',
                'body' => 'Silakan baca materi pertemuan pertama. Ini adalah data contoh.',
                'sent_at' => '2026-12-16 09:00:00',
                'is_starred' => true,
            ],
        );

        $user->attachments()->firstOrCreate(
            ['message_id' => $message->id, 'filename' => 'materi-contoh.pdf'],
            ['mime_type' => 'application/pdf', 'size' => 0, 'disk' => 'local', 'path' => null],
        );

        $user->tasks()->firstOrCreate(
            ['message_id' => $message->id, 'title' => 'Baca materi pertemuan pertama'],
            ['status' => 'detected'],
        );
    }
}
