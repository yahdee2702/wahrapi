<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh halaman File. Jalankan dengan `./docker.sh dev:seed FileDemoSeeder`.
 */
class FileDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $user = User::firstOrCreate(
            ['phone' => '6280000000001'],
            ['name' => 'Mahasiswa Demo'],
        );

        $sessions = [
            'pribadi' => $user->whatsappSessions()->firstOrCreate(
                ['session_name' => 'demo-pribadi-'.$user->id],
                ['display_name' => 'Akun Pribadi', 'status' => 'connected', 'secret_hash' => 'demo', 'connected_at' => now(), 'completed_at' => now()],
            ),
            'kampus' => $user->whatsappSessions()->firstOrCreate(
                ['session_name' => 'demo-kampus-'.$user->id],
                ['display_name' => 'Akun Kampus', 'status' => 'connected', 'secret_hash' => 'demo', 'connected_at' => now(), 'completed_at' => now()],
            ),
        ];

        $chats = [];
        foreach ([
            ['Basis Data A', 'group', 'pribadi'],
            ['Jaringan Komputer', 'group', 'pribadi'],
            ['Pak Andi (Dosen)', 'contact', 'kampus'],
            ['Kelompok TA', 'group', 'kampus'],
        ] as $index => [$name, $type, $session]) {
            $chats[$name] = $user->chats()->firstOrCreate(
                ['whatsapp_session_id' => $sessions[$session]->id, 'whatsapp_id' => "demo-chat-{$index}@g.us"],
                ['name' => $name, 'type' => $type, 'is_tracked' => true],
            );
        }

        // [nama file, mime, ukuran tampilan, chat, waktu, simpan file contoh?]
        $files = [
            ['Materi_P5.pdf', 'application/pdf', 2_202_009, 'Basis Data A', now()->setTime(9, 2), true],
            ['Modul_6.pdf', 'application/pdf', 1_468_006, 'Jaringan Komputer', now()->setTime(8, 40), true],
            ['Jadwal_UAS.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 98_304, 'Pak Andi (Dosen)', now()->subDays(11), false],
            ['Tugas_3.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 188_416, 'Kelompok TA', now()->subDays(9), false],
            ['ERD_Final.png', 'image/png', 524_288, 'Kelompok TA', now()->subDays(1)->setTime(19, 15), true],
            ['Modul_10_Laravel.pdf', 'application/pdf', 3_145_728, 'Basis Data A', now()->subDays(2), true],
            ['Rekaman_Kelas.mp4', 'video/mp4', 48_234_496, 'Jaringan Komputer', now()->subDays(4), false],
        ];

        foreach ($files as $index => [$filename, $mime, $size, $chat, $sentAt, $storeSample]) {
            $message = $user->messages()->firstOrCreate(
                ['chat_id' => $chats[$chat]->id, 'whatsapp_id' => "demo-file-{$index}"],
                ['sender_id' => 'demo-sender@c.us', 'sender_name' => 'Pengirim Demo', 'body' => null, 'sent_at' => $sentAt],
            );

            $path = null;
            if ($storeSample) {
                $path = "attachments/demo/{$user->id}/{$filename}";
                Storage::disk('local')->put($path, $this->sampleContent($mime));
            }

            $user->attachments()->firstOrCreate(
                ['message_id' => $message->id, 'filename' => $filename],
                ['mime_type' => $mime, 'size' => $size, 'disk' => 'local', 'path' => $path],
            );
        }

        foreach ([
            ['Link meet kelas pengganti: https://meet.google.com/abc-defg-hij', 'Basis Data A'],
            ['Pengumpulan tugas di https://lms.example.ac.id/tugas/3 ya', 'Kelompok TA'],
            ['Referensi: https://laravel.com/docs/livewire', 'Jaringan Komputer'],
        ] as $index => [$body, $chat]) {
            $user->messages()->firstOrCreate(
                ['chat_id' => $chats[$chat]->id, 'whatsapp_id' => "demo-link-{$index}"],
                ['sender_id' => 'demo-sender@c.us', 'sender_name' => 'Pengirim Demo', 'body' => $body, 'sent_at' => now()->subDays($index)],
            );
        }
    }

    private function sampleContent(string $mime): string
    {
        if ($mime === 'image/png') {
            $image = imagecreatetruecolor(320, 200);
            imagefill($image, 0, 0, imagecolorallocate($image, 43, 43, 245));
            ob_start();
            imagepng($image);

            return (string) ob_get_clean();
        }

        return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            ."3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 144]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";
    }
}
