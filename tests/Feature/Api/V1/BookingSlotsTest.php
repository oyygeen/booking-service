<?php

namespace Tests\Feature\Api\V1;

use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingSlotsTest extends TestCase
{
    use RefreshDatabase;

    private string $endpoint = '/api/v1/slots';

    public function test_it_returns_available_slots_successfully(): void
    {
        // Given: Комната с графиком работы на 1 час и шагом слота в 30 минут
        $room = Room::factory()->create([
            'work_from' => '09:00:00',
            'work_to' => '10:00:00',
            'slot_step_minutes' => 30,
        ]);

        $date = now()->addDay()->format('Y-m-d');

        // When: Запрашиваем доступные слоты на завтрашний день
        $response = $this->getJson($this->endpoint . "?room_id={$room->id}&date={$date}");

        // Then: Получаем HTTP 200 и массив данных в ключе 'data'
        $response->assertStatus(200)
            ->assertJsonMissingValidationErrors()
            ->assertJsonCount(2, 'data');
    }

    public function test_it_fails_validation_when_required_fields_are_missing(): void
    {
        // When: Вызываем эндпоинт без параметров
        $response = $this->getJson($this->endpoint);

        // Then: Получаем HTTP 422 и ошибки валидации для обязательных полей
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['room_id', 'date']);
    }

    public function test_it_fails_validation_with_invalid_data_formats(): void
    {
        // When: Делаем запрос с невалидными типами данных
        $response = $this->getJson($this->endpoint . '?room_id=999&date=15-06-2026');

        // Then: Проверяем триггер ошибок валидации формата
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['room_id', 'date']);

        // Given: Попытка запросить слоты на прошедший день
        $pastDate = now()->subDay()->format('Y-m-d');
        $room = Room::factory()->create();

        // When: Отправляем запрос с датой в прошлом
        $responsePast = $this->getJson($this->endpoint . "?room_id={$room->id}&date={$pastDate}");

        // Then: Система отклоняет запрос, запрещая исторические бронирования
        $responsePast->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }
}
