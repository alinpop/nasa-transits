<?php declare(strict_types=1);

namespace AlinPop\NasaTransits\Exception;

class HorizonsApiException extends NasaTransitsException
{
    public function __construct(string $message, private readonly ?int $statusCode = null)
    {
        parent::__construct($message);
    }

    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }
}
