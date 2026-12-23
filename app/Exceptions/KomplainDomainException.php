<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

class KomplainDomainException extends RuntimeException
{
    public function __construct(
        public readonly int $httpStatus,
        string $message,
        public readonly string $errorStatus,
        public readonly array $details = []
    ) {
        parent::__construct($message, $httpStatus);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'error' => [
                'code' => $this->httpStatus,
                'message' => $this->getMessage(),
                'status' => $this->errorStatus,
                'details' => $this->details ?: (object) [],
            ],
        ], $this->httpStatus);
    }
}
