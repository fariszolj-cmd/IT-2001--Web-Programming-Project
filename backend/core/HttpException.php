<?php

/**
 * An error with a known HTTP status. Thrown anywhere (middleware, services, routes)
 * and turned into a JSON response by ErrorHandlerMiddleware.
 */
class HttpException extends RuntimeException
{
    private int $status;

    public function __construct(int $status, string $message)
    {
        parent::__construct($message);
        $this->status = $status;
    }

    public function getStatus(): int
    {
        return $this->status;
    }
}
