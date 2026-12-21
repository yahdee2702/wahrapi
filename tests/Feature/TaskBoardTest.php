<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsappSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaskBoardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('tugas.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_tugas_page_with_only_their_own_tasks(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Task::factory()->for($user)->create([
            'title' => 'Laporan praktikum Modul 10',
            'course' => 'Basis Data',
            'status' => Task::STATUS_TODO,
        ]);

        Task::factory()->for($otherUser)->create([
            'title' => 'Tugas Rahasia User Lain',
            'course' => 'Rahasia',
            'status' => Task::STATUS_TODO,
        ]);

        $this->actingAs($user)
            ->get(route('tugas.index'))
            ->assertOk()
            ->assertSee('Tugas')
            ->assertSee('Deadline terdekat')
            ->assertSee('Belum dikerjakan')
            ->assertSee('Sedang dikerjakan')
            ->assertSee('Selesai')
            ->assertSee('Laporan praktikum Modul 10')
            ->assertSee('Basis Data')
            ->assertDontSee('Tugas Rahasia User Lain');
    }

    public function test_nearest_deadlines_displays_up_to_three_incomplete_tasks_sorted_by_due_date(): void
    {
        $user = User::factory()->create();

        Task::factory()->for($user)->done()->create([
            'title' => 'Sudah Selesai Paling Cepat',
            'due_at' => now()->addHours(2),
        ]);
        Task::factory()->for($user)->create([
            'title' => 'Deadline Pertama',
            'due_at' => now()->addDays(1),
        ]);
        Task::factory()->for($user)->inProgress()->create([
            'title' => 'Deadline Kedua',
            'due_at' => now()->addDays(2),
        ]);
        Task::factory()->for($user)->create([
            'title' => 'Deadline Ketiga',
            'due_at' => now()->addDays(3),
        ]);
        Task::factory()->for($user)->create([
            'title' => 'Deadline Keempat',
            'due_at' => now()->addDays(5),
        ]);

        $component = Livewire::actingAs($user)->test('livewire.task-board');
        $deadlines = $component->instance()->nearestDeadlines;

        $this->assertCount(3, $deadlines);
        $this->assertSame(
            ['Deadline Pertama', 'Deadline Kedua', 'Deadline Ketiga'],
            $deadlines->pluck('title')->all()
        );
    }

    public function test_user_can_search_tasks_by_title_or_course(): void
    {
        $user = User::factory()->create();

        Task::factory()->for($user)->create([
            'title' => 'Skema Relasional ERD',
            'course' => 'Basis Data',
            'due_at' => null,
        ]);
        Task::factory()->for($user)->create([
            'title' => 'Tugas subnetting',
            'course' => 'Jarkom',
            'due_at' => null,
        ]);

        Livewire::actingAs($user)
            ->test('livewire.task-board')
            ->set('search', 'subnetting')
            ->assertSee('Tugas subnetting')
            ->assertDontSee('Skema Relasional ERD')
            ->set('search', 'Basis Data')
            ->assertSee('Skema Relasional ERD')
            ->assertDontSee('Tugas subnetting');
    }

    public function test_user_can_filter_tasks_by_week_lecturer_and_whatsapp_session(): void
    {
        $user = User::factory()->create();

        $personalSession = WhatsappSession::create([
            'user_id' => $user->id,
            'session_name' => 'pribadi-1',
            'display_name' => 'Akun Pribadi',
            'status' => 'connected',
            'secret_hash' => 'secret-1',
        ]);

        $workSession = WhatsappSession::create([
            'user_id' => $user->id,
            'session_name' => 'kerja-1',
            'display_name' => 'Akun Kerja',
            'status' => 'connected',
            'secret_hash' => 'secret-2',
        ]);

        $chat = Chat::create([
            'user_id' => $user->id,
            'whatsapp_session_id' => $workSession->id,
            'whatsapp_id' => 'group-1@g.us',
            'name' => 'Pemrograman Web',
            'type' => 'group',
            'is_tracked' => true,
        ]);

        $message = Message::create([
            'user_id' => $user->id,
            'chat_id' => $chat->id,
            'whatsapp_id' => 'msg-1',
            'sender_id' => 'dosen@c.us',
            'sender_name' => 'Pak Andi',
            'body' => 'Kumpulkan final project minggu depan.',
            'sent_at' => now(),
        ]);

        Task::factory()->for($user)->fromLecturer()->create([
            'title' => 'Tugas Dari Dosen Minggu Ini',
            'whatsapp_session_id' => $personalSession->id,
            'due_at' => now()->startOfWeek()->addDays(2),
        ]);

        Task::factory()->for($user)->create([
            'title' => 'Tugas Kelompok Bulan Depan',
            'message_id' => $message->id,
            'from_lecturer' => false,
            'due_at' => now()->addWeeks(3),
        ]);

        $component = Livewire::actingAs($user)->test('livewire.task-board');

        $component->call('toggleWeekFilter');
        $this->assertSame(
            ['Tugas Dari Dosen Minggu Ini'],
            $component->instance()->filteredTasks->pluck('title')->all()
        );

        $component->call('resetFilters')->call('toggleLecturerFilter');
        $this->assertSame(
            ['Tugas Dari Dosen Minggu Ini'],
            $component->instance()->filteredTasks->pluck('title')->all()
        );

        $component->call('resetFilters')->call('toggleSessionFilter', $workSession->id);
        $this->assertSame(
            ['Tugas Kelompok Bulan Depan'],
            $component->instance()->filteredTasks->pluck('title')->all()
        );

        $component->call('resetFilters');
        $this->assertCount(2, $component->instance()->filteredTasks);
    }

    public function test_user_can_create_manual_task_without_message_and_validates_title(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)->test('livewire.task-board');

        $component->call('openCreateModal', Task::STATUS_IN_PROGRESS)
            ->set('formTitle', '')
            ->call('saveTask')
            ->assertHasErrors(['formTitle' => 'required']);

        $component->set('formTitle', 'Final project Laravel')
            ->set('formCourse', 'PWeb')
            ->set('formDueAt', '2026-12-25T23:59')
            ->set('formSourceLabel', 'Dari Kelompok TA')
            ->set('formFromLecturer', true)
            ->call('saveTask')
            ->assertHasNoErrors()
            ->assertDispatched('close-modal');

        $task = Task::where('user_id', $user->id)->sole();

        $this->assertNull($task->message_id);
        $this->assertSame('Final project Laravel', $task->title);
        $this->assertSame('PWeb', $task->course);
        $this->assertSame(Task::STATUS_IN_PROGRESS, $task->status);
        $this->assertSame('Dari Kelompok TA', $task->source_label);
        $this->assertTrue($task->from_lecturer);
        $this->assertNotNull($task->confirmed_at);
        $this->assertNull($task->completed_at);
    }

    public function test_user_can_edit_and_delete_their_own_task(): void
    {
        $user = User::factory()->create();

        $task = Task::factory()->for($user)->create([
            'title' => 'Judul Lama',
            'status' => Task::STATUS_TODO,
            'completed_at' => null,
        ]);

        $component = Livewire::actingAs($user)->test('livewire.task-board');

        $component->call('openEditModal', $task->id)
            ->assertDispatched('open-modal')
            ->set('formTitle', 'Judul Baru')
            ->set('formStatus', Task::STATUS_DONE)
            ->call('saveTask')
            ->assertHasNoErrors();

        $task->refresh();
        $this->assertSame('Judul Baru', $task->title);
        $this->assertSame(Task::STATUS_DONE, $task->status);
        $this->assertNotNull($task->completed_at);

        $component->call('confirmDelete', $task->id)
            ->assertDispatched('open-modal')
            ->call('deleteTask')
            ->assertDispatched('close-modal');

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_user_can_sort_and_move_task_across_kanban_columns(): void
    {
        $user = User::factory()->create();

        $firstDone = Task::factory()->for($user)->done()->create([
            'title' => 'Kuis ERD',
            'position' => 0,
        ]);
        $secondDone = Task::factory()->for($user)->done()->create([
            'title' => 'Modul 9 Routing',
            'position' => 1,
        ]);
        $todoTask = Task::factory()->for($user)->create([
            'title' => 'Tugas subnetting',
            'status' => Task::STATUS_TODO,
            'position' => 0,
            'completed_at' => null,
        ]);

        $component = Livewire::actingAs($user)->test('livewire.task-board');

        $component->call('sortTask', $todoTask->id, 1, Task::STATUS_DONE);

        $this->assertSame(Task::STATUS_DONE, $todoTask->fresh()->status);
        $this->assertNotNull($todoTask->fresh()->completed_at);
        $this->assertSame(0, $firstDone->fresh()->position);
        $this->assertSame(1, $todoTask->fresh()->position);
        $this->assertSame(2, $secondDone->fresh()->position);

        $component->call('sortTask', $todoTask->id, 0, Task::STATUS_TODO);

        $this->assertSame(Task::STATUS_TODO, $todoTask->fresh()->status);
        $this->assertNull($todoTask->fresh()->completed_at);
    }

    public function test_user_can_confirm_detected_task(): void
    {
        $user = User::factory()->create();

        $task = Task::factory()->for($user)->detected()->create([
            'title' => 'Tugas Terdeteksi WA',
        ]);

        Livewire::actingAs($user)
            ->test('livewire.task-board')
            ->call('confirmDetectedTask', $task->id);

        $task->refresh();
        $this->assertSame(Task::STATUS_TODO, $task->status);
        $this->assertNotNull($task->confirmed_at);
    }

    public function test_user_cannot_modify_or_delete_another_users_task(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherTask = Task::factory()->for($otherUser)->create();

        Livewire::actingAs($user)
            ->test('livewire.task-board')
            ->call('openEditModal', $otherTask->id)
            ->assertNotFound();

        Livewire::actingAs($user)
            ->test('livewire.task-board')
            ->call('sortTask', $otherTask->id, 0, Task::STATUS_DONE)
            ->assertNotFound();

        Livewire::actingAs($user)
            ->test('livewire.task-board')
            ->call('confirmDetectedTask', $otherTask->id)
            ->assertNotFound();

        Livewire::actingAs($user)
            ->test('livewire.task-board')
            ->call('confirmDelete', $otherTask->id)
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', ['id' => $otherTask->id]);
    }
}
