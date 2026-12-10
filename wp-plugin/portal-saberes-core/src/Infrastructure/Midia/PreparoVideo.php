<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure\Midia;

use PortalSaberes\Domain\Arquivo\TipoArquivo;
use PortalSaberes\Domain\Midia\PreparoMidia;
use PortalSaberes\Domain\Midia\VersaoMidia;

final class PreparoVideo implements PreparoMidia
{
    private const LADO_WEB = 1920;
    private const LADO_CAPA = 1280;
    private const MAX_LADO = 8192;
    private const MAX_SEGUNDOS = 6 * 3600;
    private const CONTEINER = ['mp4' => 'mp4', 'm4v' => 'mp4', 'mov' => 'mov', 'webm' => 'webm', 'mkv' => 'matroska', 'ogv' => 'ogg'];
    private const ENTRADA = ['-nostdin', '-hide_banner', '-v', 'error', '-protocol_whitelist', 'file'];

    public function __construct(private ExecucaoSegura $exec) {}

    public function tipo(): TipoArquivo
    {
        return TipoArquivo::Video;
    }

    public function preparar(string $original, string $pastaTemporaria, callable $vivo): array
    {
        $info = $this->examinar($original, $vivo);
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $conteiner = self::CONTEINER[$ext] ?? throw new \RuntimeException("Formato de vídeo sem reempacotamento: .$ext");
        $duracao = $info['duracao'];

        $limpo = "$pastaTemporaria/original.$ext";
        $this->exec->rodar(['ffmpeg', ...self::ENTRADA, '-i', $original,
            '-map', '0:v:0', '-map', '0:a?', '-c', 'copy', '-dn', '-sn',
            '-map_metadata', '-1', '-map_chapters', '-1', // a rotação não é metadado: vai junto com o fluxo
            ...(in_array($conteiner, ['mp4', 'mov'], true) ? ['-movflags', '+faststart', '-write_tmcd', '0'] : []), // sem trilha de horário
            '-f', $conteiner, $limpo], max(300, (int) $duracao * 2), $vivo);
        $this->conferir($this->examinar($limpo, $vivo), $info, 'O original reempacotado', true);

        $web = "$pastaTemporaria/web.mp4";
        $this->exec->rodar(['ffmpeg', ...self::ENTRADA, '-i', $limpo,
            '-map', '0:v:0', '-map', '0:a:0?', '-vf', $this->filtro(self::LADO_WEB, $info['hdr'], 'yuv420p'),
            '-fpsmax', '60', '-c:v', 'libx264', '-preset', 'medium', '-crf', '20', '-maxrate', '10M', '-bufsize', '20M',
            '-profile:v', 'high', '-c:a', 'aac', '-b:a', '160k', '-ac', '2',
            '-map_metadata', '-1', '-movflags', '+faststart', '-f', 'mp4', $web], max(900, (int) $duracao * 30), $vivo);
        $this->conferir($this->examinar($web, $vivo), $info, 'A versão web', false);

        $capa = "$pastaTemporaria/capa.jpg";
        $this->exec->rodar(['ffmpeg', ...self::ENTRADA, '-ss', (string) min(1.0, $duracao / 10), '-i', $limpo,
            '-frames:v', '1', '-vf', $this->filtro(self::LADO_CAPA, $info['hdr'], 'yuvj420p'), '-q:v', '3', '-f', 'image2', $capa], 120, $vivo);

        return [VersaoMidia::Original->value => $limpo, VersaoMidia::Web->value => $web, VersaoMidia::Capa->value => $capa];
    }

    /** @return array{codec:string,largura:int,altura:int,duracao:float,hdr:bool} */
    private function examinar(string $arquivo, callable $vivo): array
    {
        $j = json_decode($this->exec->rodar(['ffprobe', '-v', 'error', '-protocol_whitelist', 'file', '-print_format', 'json',
            '-show_entries', 'format=duration:stream=codec_type,codec_name,width,height,color_transfer', $arquivo], 120, $vivo), true);
        $v = array_values(array_filter((array) ($j['streams'] ?? []), static fn($s): bool => ($s['codec_type'] ?? '') === 'video'))[0] ?? null;
        $duracao = (float) ($j['format']['duration'] ?? 0);
        if (!$v || (int) ($v['width'] ?? 0) < 1 || (int) ($v['height'] ?? 0) < 1) {
            throw new \RuntimeException('O arquivo não tem vídeo legível.');
        }
        if ($v['width'] > self::MAX_LADO || $v['height'] > self::MAX_LADO || $duracao <= 0 || $duracao > self::MAX_SEGUNDOS) {
            throw new \RuntimeException('Vídeo fora dos limites (tamanho ou duração).');
        }
        return ['codec' => (string) $v['codec_name'], 'largura' => (int) $v['width'], 'altura' => (int) $v['height'],
            'duracao' => $duracao, 'hdr' => in_array($v['color_transfer'] ?? '', ['arib-std-b67', 'smpte2084'], true)];
    }

    /** Confere o resultado antes de ele substituir ou acompanhar o original: nada é trocado às cegas. */
    private function conferir(array $novo, array $antes, string $oQue, bool $mesmoFluxo): void
    {
        $ok = abs($novo['duracao'] - $antes['duracao']) < 1.0
            && (!$mesmoFluxo || ($novo['codec'] === $antes['codec'] && $novo['largura'] === $antes['largura'] && $novo['altura'] === $antes['altura']));
        if (!$ok) {
            throw new \RuntimeException("$oQue não confere com o vídeo enviado.");
        }
    }

    /** Reduz para caber em $lado × $lado (sem aumentar) e, se HDR, mapeia os tons para SDR (BT.709). */
    private function filtro(int $lado, bool $hdr, string $formato): string
    {
        $tons = $hdr ? 'zscale=t=linear:npl=100,format=gbrpf32le,zscale=p=bt709,tonemap=hable:desat=0,zscale=t=bt709:m=bt709:r=tv,' : '';
        return $tons . "scale=w='min($lado,iw)':h='min($lado,ih)':force_original_aspect_ratio=decrease:force_divisible_by=2:flags=lanczos,format=$formato";
    }
}
