import { expect, Page, test } from '@playwright/test';

/**
 * HU-05 · Obtener una ruta, HU-06 (CA2) y HU-09 (sin escaleras).
 *
 * La ruta es por el grafo EXTERIOR y termina en la entrada de un edificio; al
 * llegar se ofrece "Ver detalle del edificio" (plano del piso, HU-03).
 *
 * Usa la página /pruebas/ruta y el grafo de ejemplo (GrafoJugueteSeeder).
 * Antes de la suite:  php artisan migrate:fresh --seed --seeder=GrafoJugueteSeeder
 * sobre la base campus_uta_test, con el servidor apuntando a ella.
 */

const DICI = 'Departamento de Ingeniería en Computación e Informática';

/** Valor de la opción de un <select> cuyo texto coincide con `texto`. */
async function valorDe(page: Page, testid: string, texto: string | RegExp): Promise<string> {
  const valor = await page
    .locator(`[data-testid="${testid}"] option`, { hasText: texto })
    .first()
    .getAttribute('value');
  expect(valor, `opción ${texto} en ${testid}`).toBeTruthy();
  return valor as string;
}

async function elegirOrigen(page: Page, texto: string | RegExp) {
  await page.getByTestId('p4-origen-select').selectOption(await valorDe(page, 'p4-origen-select', texto));
}

async function irA(page: Page, destino: string | RegExp) {
  await page.getByTestId('p5-destino-select').selectOption(await valorDe(page, 'p5-destino-select', destino));
  await page.getByTestId('p5-ir').click();
}

test.describe('HU-05 · Obtener una ruta', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/pruebas/ruta');
    await expect(page.getByTestId('mapa')).toBeVisible();
    await expect(page.getByTestId('p4-origen-select').locator('option')).not.toHaveCount(1);
  });

  test('CA1: muestra distancia y tiempo estimado hasta el edificio', async ({ page }) => {
    await elegirOrigen(page, 'Entrada del campus');
    await irA(page, DICI);

    await expect(page.getByTestId('p5-resumen')).toBeVisible();
    await expect(page.getByTestId('p5-distancia')).toHaveText(/\d+ m/);
    await expect(page.getByTestId('p5-tiempo')).toHaveText(/\d+ min/);
    await expect(page.getByTestId('p5-destino')).toContainText(`Destino: ${DICI}`);
    await expect(page.getByTestId('p5-mensaje')).toBeHidden();
  });

  test('CA4: al llegar a un edificio se ofrece ver su detalle', async ({ page }) => {
    await elegirOrigen(page, 'Entrada del campus');
    await irA(page, DICI);

    await expect(page.getByTestId('p5-ver-detalle')).toHaveText(`Ver detalle de ${DICI}`);
    await page.getByTestId('p5-ver-detalle').click();

    await expect(page.getByTestId('p5-detalle-edificio')).toBeVisible();
    await expect(page.getByTestId('p5-detalle-edificio')).toContainText('plano');
  });

  test('CA4: si el destino es una sala, la ruta llega al edificio y el detalle resalta la sala', async ({ page }) => {
    await elegirOrigen(page, 'Entrada del campus');
    await irA(page, /Jefatura de Carrera ICCI/);

    await expect(page.getByTestId('p5-destino')).toContainText('Jefatura de Carrera ICCI (piso 2)');
    await page.getByTestId('p5-ver-detalle').click();

    await expect(page.getByTestId('p5-detalle-edificio')).toContainText('Jefatura de Carrera ICCI');
    await expect(page.getByTestId('p5-detalle-edificio')).toContainText('piso 2');
  });

  test('si el destino no es un edificio, no se ofrece el detalle', async ({ page }) => {
    await elegirOrigen(page, 'Entrada del campus');
    await irA(page, /^N03 · Vereda norte$/);

    await expect(page.getByTestId('p5-resumen')).toBeVisible();
    await expect(page.getByTestId('p5-ver-detalle')).toBeHidden();
  });

  test('CA6: si origen y destino coinciden dice "Ya estás aquí"', async ({ page }) => {
    await elegirOrigen(page, 'Entrada del campus');
    await irA(page, /^N01 · Entrada del campus$/);

    await expect(page.getByTestId('p5-mensaje')).toHaveText('Ya estás aquí.');
    await expect(page.getByTestId('p5-resumen')).toBeHidden();
  });

  test('sin origen pide indicar dónde está el usuario', async ({ page }) => {
    await irA(page, DICI);

    await expect(page.getByTestId('p5-mensaje')).toHaveText('Primero indica dónde estás.');
  });
});

test.describe('HU-09 · Evitar escaleras', () => {
  test('con "Sin escaleras" la ruta a la Biblioteca toma la rampa y es más larga', async ({ page }) => {
    await page.goto('/pruebas/ruta');
    await expect(page.getByTestId('p4-origen-select').locator('option')).not.toHaveCount(1);
    await elegirOrigen(page, 'Entrada del campus');
    await irA(page, /^Biblioteca$/);

    const distancia = page.getByTestId('p5-distancia');
    await expect(distancia).toHaveText(/\d+ m/);
    const conEscaleras = await distancia.innerText();

    await page.getByTestId('p9-sin-escaleras').check();
    await expect(distancia).not.toHaveText(conEscaleras);
    expect(parseInt(await distancia.innerText())).toBeGreaterThan(parseInt(conEscaleras));

    await page.getByTestId('p9-sin-escaleras').uncheck();
    await expect(distancia).toHaveText(conEscaleras);
  });
});
