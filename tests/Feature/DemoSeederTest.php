<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Chat;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsappSession;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_membuat_data_dashboard_yang_konsisten(): void
    {
        $this->seed(DemoSeeder::class);

        $user = User::where('phone', '6280000000001')->firstOrFail();

        $session = WhatsappSession::where('session_name', 'demo-'.$user->id)->firstOrFail();

        $this->assertSame('connected', $session->status);
        $this->assertSame('Akun Demo', $session->display_name);

        $this->assertSame(3, $user->chats()->count());
        $this->assertSame(3, $user->chats()->tracked()->count());
        $this->assertSame([3, 2, 1], $user->chats()->orderByDesc('priority')->pluck('priority')->all());

        $this->assertSame(7, $user->messages()->count());
        $this->assertSame(3, $user->attachments()->count());
        $this->assertSame(1, $user->tasks()->count());

        $task = $user->tasks()->firstOrFail();
        $this->assertSame('Kumpulkan tugas Pemrograman Web', $task->title);
        $this->assertSame('detected', $task->status);
        $this->assertNotNull($task->due_at);

        foreach ($user->chats as $chat) {
            $this->assertSame($user->id, $chat->user_id);
            $this->assertSame($session->id, $chat->whatsapp_session_id);
        }
    }

    public function test_demo_seeder_dapat_dijalankan_dua_kali_tanpa_menduplikasi_data(): void
    {
        $this->seed(DemoSeeder::class);
        $firstCounts = [
            'chats' => Chat::count(),
            'messages' => Message::count(),
            'attachments' => Attachment::count(),
            'tasks' => Task::count(),
        ];

        $this->seed(DemoSeeder::class);

        $this->assertSame($firstCounts, [
            'chats' => Chat::count(),
            'messages' => Message::count(),
            'attachments' => Attachment::count(),
            'tasks' => Task::count(),
        ]);
    }

    public function test_demo_seeder_tidak_jalan_di_lingkungan_produksi(): void
    {
        app()['env'] = 'production';

        $this->seed(DemoSeeder::class);

        $this->assertSame(0, User::count());
    }
}
