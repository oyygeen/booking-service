<?php

namespace Tests\Feature\Api\V1;

use App\Actions\CreateHoldAction;
use App\Dto\HoldResultData;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class BookingHoldTest extends TestCase
{
    use RefreshDatabase;

    private string $endpoint = '/api/v1/bookings/hold';

    protected function setUp(): void
    {
        parent::setUp();
        Redis::spy();
    }

    public function test_it_creates_hold_successfully_at_http_layer(): void
    {
        // Given: Подготовка тестовой переговорной и подмена бизнес-логики
        $room = Room::factory()->create(['is_active' => 1]);
        $mockResult = new HoldResultData(redisKey: 'test_key', redisField: 'test_field', ttl: 300);

        $this->mock(CreateHoldAction::class)
            ->shouldReceive('execute')
            ->once()
            ->andReturn($mockResult);

        // Фиксируем валидные временные интервалы в будущем
        $startedAt = now()->addDays(2)->setTime(12, 0, 0)->toDateTimeString();
        $endedAt = now()->addDays(2)->setTime(12, 30, 0)->toDateTimeString();

        // When: Отправка POST-запроса с эмуляцией заголовков API Gateway
        $response = $this->withHeader('X-User-Id', '1')
            ->postJson($this->endpoint, [
                'room_id' => $room->id,
                'started_at' => $startedAt,
                'ended_at' => $endedAt,
                'authenticated_user_id' => 1,
            ]);

        // Then: Проверка успешного HTTP-статуса 201 и структуры json от HoldResource
        $response->assertStatus(201)
            ->assertJsonPath('data.redis_key', 'test_key')
            ->assertJsonStructure([
                'data' => ['redis_key', 'redis_field', 'hold_ttl', 'expires_at'],
                'success',
                'message'
            ]);
    }

    public function test_it_fails_validation_when_room_is_inactive(): void
    {
        // Given: Создание деактивированной комнаты, недоступной для бронирования
        $room = Room::factory()->create(['is_active' => false]);

        $startedAt = now()->addDays(2)->setTime(12, 0, 0)->toDateTimeString();
        $endedAt = now()->addDays(2)->setTime(12, 30, 0)->toDateTimeString();

        // When: Попытка заблокировать слот в неактивной комнате
        $response = $this->withHeader('X-User-Id', '1')
            ->postJson($this->endpoint, [
                'room_id' => $room->id,
                'started_at' => $startedAt,
                'ended_at' => $endedAt,
                'authenticated_user_id' => 1,
            ]);

        // Then: Ожидание HTTP-статуса 422 и ошибки валидации для конкретного поля room_id
        $response->assertStatus(422)->assertJsonValidationErrors(['room_id']);
    }
}
