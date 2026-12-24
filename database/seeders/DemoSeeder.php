<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        // Data fiktif khusus lokal; tidak ada koneksi WhatsApp, OTP, atau file yang benar-benar diunduh.
        $user = User::firstOrCreate(
            ['phone' => '6280000000001'],
            ['name' => 'Mahasiswa Demo'],
        );

        $session = $user->whatsappSessions()->firstOrCreate(
            ['session_name' => 'demo-'.$user->id],
            [
                'display_name' => 'Akun Demo',
                'status' => 'connected',
                'waha_status' => 'WORKING',
                'current_step' => 3,
                'secret_hash' => hash('sha256', 'demo-'.$user->id),
                'connected_phone' => '6280000000001@s.whatsapp.net',
                'connected_at' => now()->subDays(7),
            ],
        );

        $this->seedChat($user, $session, [
            'whatsapp_id' => 'demo-group-1@g.us',
            'name' => 'Kelas Pemrograman Web',
            'type' => 'group',
            'priority' => 3,
            'messages' => [
                ['body' => 'Assalamualaikum, jangan lupa tugas PWeb dikumpul Jumat ini ya.', 'sender' => 'Dosen Pengampu', 'days' => 2],
                ['body' => 'Baik Pak, kami akan kerjakan berkelompok.', 'sender' => 'Budi Santoso', 'days' => 2],
                ['body' => 'File tugas terlampir. Silakan dipelajari.', 'sender' => 'Dosen Pengampu', 'days' => 1, 'attachments' => [
                    ['filename' => 'Tugas_PWeb.pdf', 'mime' => 'application/pdf', 'size' => 245760, 'image' => false],
                    ['filename' => 'brief-tugas.jpg', 'mime' => 'image/jpeg', 'size' => 102400, 'image' => true],
                ]],
            ],
            'task' => ['title' => 'Kumpulkan tugas Pemrograman Web', 'course' => 'Pemrograman Web', 'due' => 2],
        ]);

        $this->seedChat($user, $session, [
            'whatsapp_id' => 'demo-group-2@g.us',
            'name' => 'Tugas Basis Data',
            'type' => 'group',
            'priority' => 2,
            'messages' => [
                ['body' => 'ERD revisi sudah saya unggah, tolong dicek.', 'sender' => 'Dewi Lestari', 'days' => 3, 'attachments' => [
                    ['filename' => 'ERD-Revisi.docx', 'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'size' => 87040, 'image' => false],
                ]],
                ['body' => 'Sudah saya baca, ada catatan di bagian relasi M:N.', 'sender' => 'Ruang Dosen', 'days' => 1],
            ],
        ]);

        $this->seedChat($user, $session, [
            'whatsapp_id' => 'demo-contact-1@c.us',
            'name' => 'Ruang Dosen',
            'type' => 'contact',
            'priority' => 1,
            'messages' => [
                ['body' => 'Jadwal bimbingan dipindah ke Rabu pukul 13.00.', 'sender' => 'Ruang Dosen', 'days' => 1],
                ['body' => 'Link materi: https://contoh.ac.id/materi-pweb', 'sender' => 'Ruang Dosen', 'days' => 4],
            ],
        ]);
    }

    /**
     * @param  array{whatsapp_id: string, name: string, type: string, priority: int, messages: list<array{body: string, sender: string, days: int, attachments?: list<array{filename: string, mime: string, size: int, image: bool}>}>, task?: array{title: string, course: string, due: int}}  $chat
     */
    private function seedChat(User $user, $session, array $chat): void
    {
        $model = $user->chats()->firstOrCreate(
            ['whatsapp_session_id' => $session->id, 'whatsapp_id' => $chat['whatsapp_id']],
            [
                'name' => $chat['name'],
                'type' => $chat['type'],
                'priority' => $chat['priority'],
                'is_tracked' => true,
            ],
        );

        foreach ($chat['messages'] as $index => $data) {
            $message = $user->messages()->firstOrCreate(
                ['chat_id' => $model->id, 'whatsapp_id' => "demo-message-{$chat['whatsapp_id']}-{$index}"],
                [
                    'sender_id' => str($data['sender'])->slug().'-demo@c.us',
                    'sender_name' => $data['sender'],
                    'body' => $data['body'],
                    'sent_at' => Carbon::now()->subDays($data['days'])->setTime(9 + $index, 15),
                ],
            );

            foreach ($data['attachments'] ?? [] as $attachment) {
                $user->attachments()->firstOrCreate(
                    ['message_id' => $message->id, 'filename' => $attachment['filename']],
                    [
                        'mime_type' => $attachment['mime'],
                        'size' => $attachment['size'],
                        'disk' => 'local',
                        'path' => null, // Tidak ada file fisik; nama file saja untuk pratinjau UI.
                    ],
                );
            }
        }

        if (isset($chat['task'])) {
            $firstMessage = $user->messages()
                ->where('chat_id', $model->id)
                ->orderBy('sent_at')
                ->first();

            $user->tasks()->firstOrCreate(
                ['message_id' => $firstMessage?->id, 'title' => $chat['task']['title']],
                [
                    'whatsapp_session_id' => $session->id,
                    'course' => $chat['task']['course'],
                    'source_label' => 'Dari Dosen · '.$chat['name'],
                    'from_lecturer' => true,
                    'due_at' => Carbon::now()->addDays($chat['task']['due'])->setTime(23, 59),
                    'status' => 'detected',
                ],
            );
        }
    }
}
