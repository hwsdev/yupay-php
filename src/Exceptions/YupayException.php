<?php

namespace Yupay\Exceptions;

use Exception;

/**
 * Thrown on any Yupay API error or transport failure.
 *
 *   try {
 *       $yupay->createCharge([...]);
 *   } catch (YupayException $e) {
 *       $e->getMessage();   // human-readable error
 *       $e->statusCode;     // HTTP status (null on transport error)
 *       $e->response;       // decoded error body, incl. ['errors' => …] on 422
 *   }
 */
class YupayException extends Exception
{
    /** HTTP status code, or null for a transport-level failure. */
    public ?int $statusCode;

    /**
     * Decoded response body (e.g. ['message' => …, 'errors' => […]]).
     *
     * @var array<string, mixed>
     */
    public array $response;

    /**
     * @param array<string, mixed> $response
     */
    public function __construct(string $message, ?int $statusCode = null, array $response = [])
    {
        parent::__construct($message, (int) $statusCode);

        $this->statusCode = $statusCode;
        $this->response   = $response;
    }

    /**
     * Validation errors keyed by field, when the API returned 422.
     *
     * @return array<string, array<int, string>>
     */
    public function validationErrors(): array
    {
        return $this->response['errors'] ?? [];
    }
}
