<?php
declare(strict_types=1);

/** Demande de redirection (302), interceptée par App. */
final class Redirect extends RuntimeException
{
    public function __construct(public readonly string $to) { parent::__construct($to); }
}
