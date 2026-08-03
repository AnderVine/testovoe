<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Notification\NotificationCreateAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\NotificationIndexRequest;
use App\Http\Requests\Notification\NotificationStoreRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Repositories\Notification\NotificationRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationCreateAction $notificationCreateAction,
        private readonly NotificationRepository $notificationRepository,
    ) {}

    /**
     * История уведомлений пользователя
     */
    public function index(NotificationIndexRequest $request): AnonymousResourceCollection
    {
        $notifications = $this->notificationRepository
            ->findByFilter($request->getFilter())
            ->paginate($request->getPerPage());

        return NotificationResource::collection($notifications);
    }

    /**
     * Повтор запроса с тем же заголовком Idempotency-Key возвращает уже созданное уведомление и код 200
     *
     * @throws Throwable
     */
    public function store(NotificationStoreRequest $request): JsonResponse
    {
        $notification = $this->notificationCreateAction->execute($request->getDto());

        return NotificationResource::make($notification)
            ->response()
            ->setStatusCode($notification->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK);
    }

    public function show(Notification $notification): NotificationResource
    {
        return NotificationResource::make($notification);
    }
}
