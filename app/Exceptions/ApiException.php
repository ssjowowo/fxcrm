<?php

namespace App\Exceptions;

use App\Http\ApiErrorCode;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ApiException extends RuntimeException
{
    public function __construct(
        public readonly ApiErrorCode $apiCode,
        ?string $message = null,
        public readonly array $details = [],
    ) {
        parent::__construct($message ?? $apiCode->defaultMessage());
    }

    public function toResponse(Request $request): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => $this->apiCode->value,
                'message' => $this->getMessage(),
                'details' => $this->details,
                'request_id' => $request->attributes->get('request_id'),
            ],
        ], $this->apiCode->httpStatus());
    }

    public static function fromException(\Throwable $e): self
    {
        return match (true) {
            $e instanceof self => $e,
            $e instanceof ValidationException => new self(
                ApiErrorCode::VALIDATION_FAILED,
                $e->getMessage(),
                ['errors' => $e->errors()],
            ),
            $e instanceof AuthenticationException => new self(ApiErrorCode::UNAUTHENTICATED, $e->getMessage()),
            $e instanceof AuthorizationException => new self(ApiErrorCode::FORBIDDEN, $e->getMessage()),
            $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => new self(ApiErrorCode::NOT_FOUND, 'Not found.'),
            $e instanceof ThrottleRequestsException => new self(ApiErrorCode::RATE_LIMITED, $e->getMessage()),
            $e instanceof HttpExceptionInterface => new self(
                match ($e->getStatusCode()) {
                    400 => ApiErrorCode::BAD_REQUEST,
                    401 => ApiErrorCode::UNAUTHENTICATED,
                    403 => ApiErrorCode::FORBIDDEN,
                    404 => ApiErrorCode::NOT_FOUND,
                    409 => ApiErrorCode::CONFLICT,
                    422 => ApiErrorCode::VALIDATION_FAILED,
                    429 => ApiErrorCode::RATE_LIMITED,
                    default => ApiErrorCode::INTERNAL_ERROR,
                },
                $e->getMessage() ?: null,
            ),
            default => new self(ApiErrorCode::INTERNAL_ERROR, app()->isProduction() ? null : $e->getMessage()),
        };
    }
}
