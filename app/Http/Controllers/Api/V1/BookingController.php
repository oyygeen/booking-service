<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\{
    GetAvailableSlotsAction,
    ConfirmBookingAction,
    CreateHoldAction
};
use App\Dto\{
    ConfirmBookingData,
    CreateHoldData
};
use App\Http\Requests\{
    ConfirmBookingRequest,
    GetSlotsRequest,
    StoreHoldRequest
};
use App\Http\Controllers\Controller;
use App\Http\Resources\{
    BookingResource,
    HoldResource,
    RoomSlotsResource
};
use Illuminate\Http\JsonResponse;

class BookingController extends Controller
{
    public function slots(GetSlotsRequest $request, GetAvailableSlotsAction $action): JsonResponse
    {
        $roomSlotsData = $action->execute(
            (int)$request->input('room_id'),
            $request->input('date')
        );

        return (new RoomSlotsResource($roomSlotsData))
            ->response()
            ->setStatusCode(200);
    }

    public function hold(StoreHoldRequest $request, CreateHoldAction $action): JsonResponse
    {
        $dto = CreateHoldData::fromRequest($request);

        $resultData = $action->execute($dto);

        return (new HoldResource($resultData))
            ->response()
            ->setStatusCode(201);
    }

    public function confirm(ConfirmBookingRequest $request, ConfirmBookingAction $action): JsonResponse
    {
        $dto = ConfirmBookingData::fromRequest($request);

        $booking = $action->execute($dto);

        return (new BookingResource($booking))
            ->response()
            ->setStatusCode(201);
    }
}
