import { useSessionStore } from './session';

/** A identidade pública da instalação (GET /api/v1/brand, ADR-028). */
export interface Brand {
  product_name: string;
  version: string;
  tokens: string;
  logo: string | null;
  icon: string | null;
  theme_color: { light: string; dark: string };
}

/**
 * Carrega a aparência da instalação: as cores (o CSS que sobrepõe o padrão do packages/brand), o nome, a logo e o
 * ícone. Chame no main.ts dos apps; sem a API no ar, valem os padrões. Depois de salvar a aparência, chame de novo.
 * O endereço é sempre /api/v1/brand (o mesmo para a equipe e o portal).
 */
export async function loadBrand(): Promise<Brand | null> {
  let brand: Brand;
  try {
    const response = await fetch('/api/v1/brand', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    if (!response.ok) return null;
    brand = ((await response.json()) as { data: Brand }).data;
  } catch {
    return null;
  }

  let link = document.getElementById('brand-tokens') as HTMLLinkElement | null;
  if (link === null) {
    link = Object.assign(document.createElement('link'), { id: 'brand-tokens', rel: 'stylesheet' });
    document.head.appendChild(link);
  }
  link.href = brand.tokens;
  document.querySelector('meta[name="theme-color"]')?.setAttribute('content', brand.theme_color.light);
  if (brand.icon) document.querySelector('link[rel="icon"]')?.setAttribute('href', brand.icon);
  // O ícone do iPhone com a versão da aparência (ADR-034): trocou a aparência, o próximo "Adicionar à Tela de Início" pega o novo.
  document.querySelector('link[rel="apple-touch-icon"]')?.setAttribute('href', `/api/v1/brand/app-icon/apple-180.png?v=${brand.version}`);

  const session = useSessionStore();
  session.productName = brand.product_name;
  session.logo = brand.logo;
  if (!document.title || document.title === 'Demo Base' || document.title === 'Portal do cliente') document.title = brand.product_name;

  return brand;
}
