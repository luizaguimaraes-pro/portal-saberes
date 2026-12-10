<?php
declare(strict_types=1);

namespace PortalSaberes\Midia;

use PortalSaberes\Domain\Armazenamento;
use PortalSaberes\Registrable;

/** Ferramentas → Saúde do site: mostra se o armazenamento de mídia responde. */
final class SaudeArmazenamento implements Registrable
{
    public function __construct(private ?Armazenamento $arm) {}

    public function register(): void
    {
        add_filter('site_status_tests', function (array $testes): array {
            $testes['direct']['ps_armazenamento'] = ['label' => 'Armazenamento de mídia', 'test' => [$this, 'testar']];
            return $testes;
        });
    }

    public function testar(): array
    {
        $base = ['label' => 'Armazenamento de mídia', 'badge' => ['label' => 'Mídia', 'color' => 'blue'], 'test' => 'ps_armazenamento', 'actions' => ''];
        if (!$this->arm) {
            return $base + ['status' => 'recommended', 'description' => '<p>Sem armazenamento externo (PS_S3_* no .env): a mídia fica no disco do servidor.</p>'];
        }
        $erro = $this->arm->diagnosticar();
        return $erro === ''
            ? $base + ['status' => 'good', 'description' => '<p>O armazenamento de mídia respondeu normalmente.</p>']
            : ['label' => 'O armazenamento de mídia não responde'] + $base + ['status' => 'critical', 'description' => '<p>' . esc_html($erro) . '</p><p>Novos envios ficam no disco até o armazenamento voltar; depois rode <code>wp portal midia sincronizar</code>.</p>'];
    }
}
