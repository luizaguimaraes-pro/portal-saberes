<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Arquivo;

/** O antivírus não respondeu. Quem recebe isto recusa o arquivo (falha fechada). */
final class AntivirusIndisponivel extends \RuntimeException {}
