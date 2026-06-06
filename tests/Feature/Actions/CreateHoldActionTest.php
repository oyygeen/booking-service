<?php

namespace Tests\Feature\Actions;

use App\Actions\CreateHoldAction;
use App\Dto\CreateHoldData;
use App\Dto\HoldResultData;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Tasks\GenerateHoldKeyTask;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateHoldActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_successfully_creates_a_hold(): void
    {
        // Given: Чистая комната и валидные параметры для бронирования слота
        $user = User::factory()->create();
        $room = Room::factory()->create();

        $startedAt = Carbon::now()->addHour()->startOfHour();
        $endedAt = $startedAt->copy()->addMinutes(30);

        $dto = new CreateHoldData(
            roomId: $room->id,
            userId: $user->id,
            startedAt: $startedAt,
            endedAt: $endedAt
        );

        $task = new GenerateHoldKeyTask();

        // Имитируем атомарную установку ключа холда
        Redis::shouldReceive('hSetNx')
            ->once()
            ->andReturn(1);

        // Имитируем успешную установку TTL для созданного холда
        Redis::shouldReceive('expire')
            ->once()
            ->andReturn(true);

        $action = new CreateHoldAction($task);

        // When: Запускаем экшен создания холда
        $result = $action->execute($dto);

        // Then: Получаем валидный объект DTO с метаданными созданного холда
        $this->assertInstanceOf(HoldResultData::class, $result);
        $this->assertEquals($result->redisKey, $result->redisKey);
        $this->assertNotEmpty($result->redisField);
        $this->assertEquals(300, $result->ttl);
    }

    public function test_throws_validation_exception_if_the_slot_is_already_booked(): void
    {
        // Given: В базе данных уже существует подтвержденный букинг на это же время
        Redis::spy();

        $room = Room::factory()->create();
        $startedAt = Carbon::now()->addHour()->startOfHour();
        $endedAt = $startedAt->copy()->addMinutes(30);

        Booking::factory()->create([
            'room_id' => $room->id,
            'status' => BookingStatus::CONFIRMED,
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
        ]);

        $dto = new CreateHoldData(
            roomId: $room->id,
            userId: User::factory()->create()->id,
            startedAt: $startedAt,
            endedAt: $endedAt
        );

        $action = new CreateHoldAction(new GenerateHoldKeyTask());

        // When + Then: Ожидаем ошибку валидации из-за пересечения с существующим бронированием
        $this->expectException(ValidationException::class);

        $action->execute($dto);
    }

    public function test_throws_validation_exception_if_the_slot_is_already_held(): void
    {
        // Given: Пытаемся занять слот, который уже кем-то удерживается
        Redis::shouldReceive('hSetNx')
            ->once()
            ->andReturn(0);

        $room = Room::factory()->create();
        $startedAt = Carbon::now()->addHour()->startOfHour();
        $endedAt = $startedAt->copy()->addMinutes(30);

        $dto = new CreateHoldData(
            roomId: $room->id,
            userId: User::factory()->create()->id,
            startedAt: $startedAt,
            endedAt: $endedAt
        );

        $action = new CreateHoldAction(new GenerateHoldKeyTask());

        // When + Then: Ожидаем ошибку валидации из-за активного чужого холда в Redis
        $this->expectException(ValidationException::class);

        $action->execute($dto);
    }
}
