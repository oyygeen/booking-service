<?php

namespace Tests\Feature\Actions;

use App\Actions\ConfirmBookingAction;
use App\Dto\ConfirmBookingData;
use App\Enums\BookingStatus;
use App\Events\BookingConfirmedEvent;
use App\Models\Room;
use App\Models\User;
use App\Tasks\GenerateHoldKeyTask;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Redis;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ConfirmBookingActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_successfully_confirms_booking(): void
    {
        // Given: Фейковое событие, комната и валидный интервал бронирования
        Event::fake();

        $user = User::factory()->create();
        $room = Room::factory()->create();
        $startedAt = Carbon::now()->addHour()->startOfHour();
        $endedAt = $startedAt->copy()->addMinutes(30);

        $dto = new ConfirmBookingData(
            roomId: $room->id,
            userId: $user->id,
            startedAt: $startedAt,
            endedAt: $endedAt
        );

        // Имитируем, что в Redis есть активный холд, принадлежащий текущему пользователю
        Redis::shouldReceive('hGet')
            ->once()
            ->andReturn((string) $user->id);

        // Успешное удаление холда из Redis после подтверждения
        Redis::shouldReceive('hDel')
            ->once()
            ->andReturn(1);

        $action = new ConfirmBookingAction(new GenerateHoldKeyTask());

        // When: Запускаем экшен подтверждения бронирования
        $booking = $action->execute($dto);

        // Then: Запись в БД зафиксирована, событие нотификации отправлено в очередь
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'room_id' => $room->id,
            'user_id' => $user->id,
            'status' => BookingStatus::CONFIRMED,
        ]);

        Event::assertDispatched(BookingConfirmedEvent::class, function ($event) use ($booking) {
            return $event->booking->id === $booking->id;
        });
    }

    public function test_throws_validation_exception_if_hold_has_expired(): void
    {
        // Given: В Redis отсутствует запись о холде (время удержания истекло)
        Redis::shouldReceive('hGet')
            ->once()
            ->andReturn(null);

        $room = Room::factory()->create();
        $startedAt = Carbon::now()->addHour()->startOfHour();
        $endedAt = $startedAt->copy()->addMinutes(30);

        $dto = new ConfirmBookingData(
            roomId: $room->id,
            userId: User::factory()->create()->id,
            startedAt: $startedAt,
            endedAt: $endedAt
        );

        $action = new ConfirmBookingAction(new GenerateHoldKeyTask());

        // When + Then: Ожидаем исключение валидации из-за отсутствия холда
        try {
            $action->execute($dto);
            $this->fail('ValidationException was not thrown');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('hold', $e->errors());
            $this->assertEquals('The reservation hold time has expired.', $e->errors()['hold'][0]);
        }
    }

    public function test_throws_validation_exception_if_slot_is_held_by_another_user(): void
    {
        // Given: В Redis записан холд, но на другого пользователя (ID 999)
        $anotherUserId = 999;

        Redis::shouldReceive('hGet')
            ->once()
            ->andReturn((string) $anotherUserId);

        $room = Room::factory()->create();
        $startedAt = Carbon::now()->addHour()->startOfHour();
        $endedAt = $startedAt->copy()->addMinutes(30);

        $currentUser = User::factory()->create();

        $dto = new ConfirmBookingData(
            roomId: $room->id,
            userId: $currentUser->id,
            startedAt: $startedAt,
            endedAt: $endedAt
        );

        $action = new ConfirmBookingAction(new GenerateHoldKeyTask());

        // When + Then: Ожидаем ошибку валидации из-за конфликта владельцев холда
        try {
            $action->execute($dto);
            $this->fail('ValidationException was not thrown');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('hold', $e->errors());
            $this->assertEquals('This slot is held by another user.', $e->errors()['hold'][0]);
        }
    }
}
