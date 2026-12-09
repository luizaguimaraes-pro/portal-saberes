<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Regra ÚNICA de quem vê o quê. Todos os pontos de saída (listagem, página, busca, REST) perguntam aqui.
 * Decisões atuais (fáceis de trocar, ver docs/ARQUITETURA.md §4):
 *  - cada usuário pertence aos povos dos sites onde é membro (multisite);
 *  - professor vê só conteúdo do próprio povo;
 *  - curadoria do povo vê tudo do seu site.
 */
final class AccessPolicy
{
    public function podeVer(Visitante $v, NivelAcesso $nivel): bool
    {
        if ($nivel === NivelAcesso::Publico || $v->curador) {
            return true;
        }
        if (!$v->logado || !$v->membroDoPovo) {
            return false;
        }
        return match ($nivel) {
            NivelAcesso::Povo        => true,
            NivelAcesso::Professores => $v->professor,
        };
    }

    /** @return list<NivelAcesso> níveis visíveis (para filtrar consultas). */
    public function visiveis(Visitante $v): array
    {
        return array_values(array_filter(NivelAcesso::cases(), fn(NivelAcesso $n) => $this->podeVer($v, $n)));
    }

    /** Sem acesso: anônimo precisa entrar; logado sem permissão recebe "sem acesso" (não adianta logar de novo). */
    public function precisaEntrar(Visitante $v): bool
    {
        return !$v->logado;
    }
}
