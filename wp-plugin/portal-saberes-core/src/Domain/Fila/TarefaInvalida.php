<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Fila;

/** Dados da tarefa fora da forma esperada: não adianta tentar de novo. */
final class TarefaInvalida extends \InvalidArgumentException {}
