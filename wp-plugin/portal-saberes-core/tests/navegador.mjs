// Regressão no navegador: abre as páginas públicas em 390px e 1440px, salva capturas e falha se houver erro no console.
//
//   PS_URL=http://192.168.100.6 PS_SAIDA=/pasta/capturas node wp-plugin/portal-saberes-core/tests/navegador.mjs
//
// Opcionais: PS_PAGINAS="xokleng/,kaingang/" (padrão: raiz e os três povos)
//            PS_PLAYWRIGHT=caminho do index.mjs do playwright-core (padrão: procura no cache do npx)
//            PS_CHROMIUM=caminho do executável (padrão: cache do Playwright)
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

const URL_BASE = (process.env.PS_URL || 'http://192.168.100.6').replace(/\/$/, '');
const SAIDA = process.env.PS_SAIDA || fs.mkdtempSync(path.join(os.tmpdir(), 'ps-navegador-'));
const PAGINAS = (process.env.PS_PAGINAS || ',xokleng/,kaingang/,guarani/').split(',');
const LARGURAS = [390, 1440];

const achar = (base, alvo) => fs.existsSync(base)
  ? fs.readdirSync(base).map((d) => path.join(base, d, alvo)).find((f) => fs.existsSync(f))
  : undefined;
const home = os.homedir();
const playwright = process.env.PS_PLAYWRIGHT || achar(path.join(home, '.npm/_npx'), 'node_modules/playwright-core/index.mjs');
const chromiumExe = process.env.PS_CHROMIUM || achar(path.join(home, '.cache/ms-playwright'), 'chrome-linux64/chrome');
if (!playwright || !chromiumExe) {
  console.error('Playwright não encontrado. Rode "npx playwright install chromium" ou informe PS_PLAYWRIGHT e PS_CHROMIUM.');
  process.exit(2);
}

const { chromium } = await import(playwright);
const navegador = await chromium.launch({ executablePath: chromiumExe });
fs.mkdirSync(SAIDA, { recursive: true });
let falhas = 0;

for (const largura of LARGURAS) {
  const pagina = await navegador.newPage({ viewport: { width: largura, height: 900 } });
  for (const caminho of PAGINAS) {
    const erros = [];
    const coletar = (texto) => erros.push(texto);
    pagina.on('console', (m) => m.type() === 'error' && coletar(m.text()));
    pagina.on('pageerror', (e) => coletar(e.message));
    const resposta = await pagina.goto(`${URL_BASE}/${caminho}`, { waitUntil: 'networkidle' });
    await pagina.waitForTimeout(1200); // animações de entrada
    const nome = (caminho.replace(/\W+/g, '-').replace(/^-|-$/g, '') || 'raiz') + `-${largura}`;
    await pagina.screenshot({ path: path.join(SAIDA, `${nome}.png`) });
    const ok = resposta?.ok() && erros.length === 0;
    falhas += ok ? 0 : 1;
    console.log(`${ok ? 'ok   ' : 'FALHA'} ${nome} status=${resposta?.status()}${erros.length ? ' erros=' + JSON.stringify(erros) : ''}`);
    pagina.removeAllListeners('console');
    pagina.removeAllListeners('pageerror');
  }
  await pagina.close();
}

await navegador.close();
console.log(`capturas em ${SAIDA}`);
process.exit(falhas ? 1 : 0);
