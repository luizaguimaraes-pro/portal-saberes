<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Admin\ConfiguracaoRedePagina;
use PortalSaberes\Domain\SenhaFraca;
use PortalSaberes\Infrastructure\Segredos\Cifra;
use PortalSaberes\Infrastructure\Segredos\CofreSegredos;
use PortalSaberes\Registrable;

/**
 * Ferramentas → Saúde do site: verificações do portal em palavras simples, com o que fazer.
 * Nunca mostra valores de senha, só se estão presentes, fracos ou legíveis.
 */
final class SaudePortal implements Registrable
{
    /** Variáveis que o WordPress nunca deve receber (docker-compose.yml lista só as necessárias). */
    private const PROIBIDAS = ['PS_DB_SENHA_ROOT', 'PS_MINIO_SENHA_ROOT', 'PS_ADMIN_SENHA', 'PS_SENHA_TESTE'];

    public function __construct(private CofreSegredos $cofre, private ClamAv $antivirus, private ?FilaRepository $fila = null) {}

    public function register(): void
    {
        add_filter('site_status_tests', function (array $testes): array {
            foreach (['chave' => 'Chave de cifra das senhas', 'senhas' => 'Senhas guardadas pela tela', 'email' => 'Envio de e-mail',
                'limpeza' => 'Limpeza automática dos pedidos', 'ambiente' => 'Senhas de serviço', 'antivirus' => 'Antivírus dos envios', 'fila' => 'Fila dos arquivos enviados'] as $id => $rotulo) {
                $testes['direct']["ps_$id"] = ['label' => $rotulo, 'test' => fn(): array => $this->{'testar' . ucfirst($id)}()];
            }
            return $testes;
        });
    }

    public function testarChave(): array
    {
        return $this->cofre->disponivel()
            ? $this->resultado('chave', 'good', 'A chave de cifra das senhas está definida', 'As senhas guardadas pela tela ficam cifradas e só abrem neste servidor.')
            : $this->resultado('chave', 'recommended', 'Sem chave de cifra para guardar senhas pela tela',
                'Sem a chave, as senhas do e-mail e do armazenamento só podem vir do arquivo de ambiente. Quem cuida do servidor resolve rodando <code>bash scripts/regenerar-segredos.sh</code>.');
    }

    public function testarSenhas(): array
    {
        $ilegiveis = array_filter(array_keys(CofreSegredos::NOMES), fn(string $n): bool => $this->cofre->origem($n) === CofreSegredos::ILEGIVEL);
        return $ilegiveis
            ? $this->resultado('senhas', 'critical', 'Há senhas guardadas que não abrem',
                'Elas foram cifradas com outra chave. Informe de novo em Rede → Portal Saberes, nas abas E-mail e Armazenamento.', $this->linkRede())
            : $this->resultado('senhas', 'good', 'As senhas guardadas pela tela abrem normalmente', 'Nenhuma senha ficou presa a uma chave antiga.');
    }

    public function testarEmail(): array
    {
        $c = Config::email();
        if ($c['servidor'] === '') {
            return $this->resultado('email', 'recommended', 'O e-mail sai pelo envio padrão do servidor',
                'E-mails de nova senha e avisos à curadoria costumam cair no spam assim. Configure um servidor de envio na aba E-mail.', $this->linkRede('email'));
        }
        if ($c['usuario'] !== '' && $this->cofre->valor('smtp_senha') === '') {
            return $this->resultado('email', 'critical', 'O servidor de e-mail tem usuário, mas está sem senha',
                'Sem a senha, nenhum e-mail sai. Informe a senha na aba E-mail.', $this->linkRede('email'));
        }
        return $this->resultado('email', 'good', 'O envio de e-mail está configurado', 'Use o botão “Enviar e-mail de teste” na aba E-mail para conferir.', $this->linkRede('email'));
    }

    /** Sem antivírus, nenhum arquivo é aceito: o envio falha fechado, nunca deixa passar sem exame. */
    public function testarAntivirus(): array
    {
        return $this->antivirus->responde()
            ? $this->resultado('antivirus', 'good', 'O antivírus está no ar', 'Todo arquivo enviado ao acervo é examinado antes de ser aceito.')
            : $this->resultado('antivirus', 'critical', 'O antivírus não responde',
                'Enquanto ele estiver fora do ar, nenhum arquivo é aceito nos envios ao acervo, nas capas das áreas nem no painel. Quem cuida do servidor resolve reiniciando o serviço do antivírus.');
    }

    /** Os arquivos enviados são examinados e anexados em segundo plano: aqui se vê se a fila anda. */
    public function testarFila(): array
    {
        $fila = $this->fila ?? new FilaRepository();
        $conta = $fila->contagem();
        $atraso = $fila->atraso();
        $dedicado = \PortalSaberes\Fila\Trabalhador::dedicadoAtivo();
        if ($atraso > 600) {
            return $this->resultado('fila', 'critical', 'Os arquivos enviados estão parados na fila',
                sprintf('Há %d arquivo(s) esperando há mais de %d minutos. Quem cuida do servidor resolve conferindo o serviço “fila” (<code>docker compose logs fila</code>).', $conta['pendente'], intdiv($atraso, 60)));
        }
        if ($conta['falhou'] > 0) {
            return $this->resultado('fila', 'recommended', 'Alguns arquivos não puderam ser processados',
                sprintf('%d tarefa(s) desistiram depois de várias tentativas, nos últimos dias. As pessoas que enviaram veem o aviso no envio ou no editor e podem mandar de novo.', $conta['falhou']));
        }
        return $dedicado
            ? $this->resultado('fila', 'good', 'A fila dos arquivos enviados está andando', 'Um serviço próprio examina e anexa os arquivos, sem deixar o painel lento.')
            : $this->resultado('fila', 'recommended', 'A fila dos arquivos depende das visitas ao site',
                'Sem o serviço “fila” no ar, os arquivos são processados pelo agendador do WordPress, que só roda quando alguém abre o site. Quem cuida do servidor resolve com <code>docker compose up -d fila</code>.');
    }

    public function testarLimpeza(): array
    {
        $agendada = is_multisite() ? $this->noSitePrincipal(static fn() => wp_next_scheduled(LimpezaPedidos::GANCHO)) : wp_next_scheduled(LimpezaPedidos::GANCHO);
        return $agendada
            ? $this->resultado('limpeza', 'good', 'A limpeza diária dos pedidos está agendada', 'Pedidos concluídos mais antigos que o prazo são apagados uma vez por dia.')
            : $this->resultado('limpeza', 'critical', 'A limpeza diária dos pedidos não está agendada',
                'Dados pessoais de pedidos antigos ficariam guardados além do prazo. Abra o site principal da rede uma vez para o agendamento voltar.');
    }

    public function testarAmbiente(): array
    {
        $problemas = [];
        foreach (self::PROIBIDAS as $v) {
            if (trim((string) (getenv($v) ?: '')) !== '') {
                $problemas[] = "a variável <code>$v</code> chega ao site e não deveria";
            }
        }
        foreach (['PS_S3_SEGREDO' => 'o segredo do armazenamento', 'DB_PASSWORD' => 'a senha do banco'] as $v => $nome) {
            $valor = $v === 'DB_PASSWORD' ? (defined('DB_PASSWORD') ? (string) DB_PASSWORD : '') : $this->cofre->valor('s3_segredo');
            $motivo = $valor === '' && $v === 'PS_S3_SEGREDO' ? '' : SenhaFraca::motivo($valor);
            if ($motivo !== '') {
                $problemas[] = "$nome $motivo";
            }
        }
        if (trim((string) (getenv('WORDPRESS_AUTH_KEY') ?: '')) === '') {
            $problemas[] = 'as chaves de sessão ainda são as da instalação; rode <code>bash scripts/regenerar-segredos.sh</code>';
        }
        if (!$problemas) {
            return $this->resultado('ambiente', 'good', 'As senhas de serviço estão protegidas', 'Nenhuma senha fraca ou administrativa chega ao site.');
        }
        $status = wp_get_environment_type() === 'production' ? 'critical' : 'recommended';
        return $this->resultado('ambiente', $status, 'Há senhas de serviço para revisar',
            '<ul><li>' . implode('</li><li>', array_map(static fn(string $p): string => ucfirst($p) . '.', $problemas)) . '</li></ul>'
            . '<p>Corrija no arquivo de ambiente do servidor. Senhas novas: <code>openssl rand -base64 24</code>.</p>');
    }

    /** $descricao é HTML fixo deste arquivo (sem dados de fora). */
    private function resultado(string $id, string $status, string $rotulo, string $descricao, string $acoes = ''): array
    {
        return ['label' => $rotulo, 'status' => $status, 'badge' => ['label' => 'Portal Saberes', 'color' => $status === 'good' ? 'green' : ($status === 'critical' ? 'red' : 'orange')],
            'description' => str_starts_with($descricao, '<') ? $descricao : "<p>$descricao</p>", 'actions' => $acoes, 'test' => "ps_$id"];
    }

    private function linkRede(string $aba = ''): string
    {
        if (!current_user_can('manage_network_options')) {
            return '';
        }
        return sprintf('<p><a href="%s">Abrir a configuração da rede</a></p>', esc_url(ConfiguracaoRedePagina::url($aba !== '' ? ['aba' => $aba] : [])));
    }

    private function noSitePrincipal(\Closure $f): mixed
    {
        switch_to_blog(get_main_site_id());
        try {
            return $f();
        } finally {
            restore_current_blog();
        }
    }
}
