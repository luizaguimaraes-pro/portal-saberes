<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Fila;

/** Falha que pode passar sozinha (antivírus reiniciando, armazenamento lento): a tarefa volta para a fila mais tarde. */
final class FalhaTemporaria extends \RuntimeException {}
