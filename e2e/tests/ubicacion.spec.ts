import { expect, Page, test } from '@playwright/test';

/**
 * HU-04 · Definir mi ubicación de origen.
 *
 * Prueba el camino REAL de producción (navigator.geolocation) fijando la
 * posición con context.setGeolocation, sin necesitar el simulador.
 * Coordenadas del grafo de ejemplo (GrafoJugueteSeeder).
 *
 * Dentro de un edificio el origen es SU ENTRADA (el interior no es un grafo).
 * CA5 (el GPS no mueve el origen fijo) y CA6 (lecturas descartadas) se prueban
 * de forma determinista en tests/js/ubicacion.test.mjs.
 */

const ENTRADA = { latitude: -18.4894, longitude: -70.299, accuracy: 8 }; // N01
const DENTRO_DICI = { latitude: -18.48925, longitude: -70.2985, accuracy: 12 };
const PRECISION_BAJA = { ...ENTRADA, accuracy: 40 };
const LEJOS = { latitude: -18.5, longitude: -70.3, accuracy: 8 };

async function abrir(page: Page) {
  await page.goto('/pruebas/ruta');
  await expect(page.getByTestId('p4-origen-select').locator('option')).not.toHaveCount(1);
}

test.describe('HU-04 · con permiso de geolocalización', () => {
  test.use({ permissions: ['geolocation'] });

  test('CA1: usa la geolocalización del dispositivo y marca mi posición', async ({ page, context }) => {
    await context.setGeolocation(ENTRADA);
    await abrir(page);

    await page.getByTestId('p4-usar-gps').click();

    await expect(page.getByTestId('p4-origen-actual')).toContainText('Entrada del campus');
    await expect(page.getByTestId('p4-origen-actual')).toContainText('(gps)');
    await expect(page.getByTestId('p4-mensaje')).toBeHidden();
  });

  test('CA3: fuera del campus avisa y ofrece el origen manual', async ({ page, context }) => {
    await context.setGeolocation(LEJOS);
    await abrir(page);

    await page.getByTestId('p4-usar-gps').click();

    await expect(page.getByTestId('p4-mensaje')).toContainText('fuera del campus');
    await expect(page.getByTestId('p4-origen-actual')).toHaveText('Sin origen');
    await expect(page.getByTestId('p4-origen-select')).toBeEnabled();
  });

  test('CA4/CA5: dentro de un edificio el origen es su entrada y se avisa', async ({ page, context }) => {
    await context.setGeolocation(DENTRO_DICI);
    await abrir(page);

    await page.getByTestId('p4-usar-gps').click();

    await expect(page.getByTestId('p4-origen-actual')).toContainText('Puerta principal DICI');
    await expect(page.getByTestId('p4-origen-actual')).toContainText('(gps-edificio)');
    await expect(page.getByTestId('p4-mensaje')).toContainText('Estás en Departamento de Ingeniería');
    await expect(page.getByTestId('p4-mensaje')).toContainText('desde su entrada');
  });

  test('CA4: con precisión baja se fija el origen pero se avisa que puede no ser exacto', async ({ page, context }) => {
    await context.setGeolocation(PRECISION_BAJA);
    await abrir(page);

    await page.getByTestId('p4-usar-gps').click();

    await expect(page.getByTestId('p4-origen-actual')).toContainText('Entrada del campus');
    await expect(page.getByTestId('p4-mensaje')).toContainText('precisión del GPS es baja');
  });

  test('el origen del GPS sirve para pedir una ruta (HU-04 → HU-05)', async ({ page, context }) => {
    await context.setGeolocation(ENTRADA);
    await abrir(page);
    await page.getByTestId('p4-usar-gps').click();
    await expect(page.getByTestId('p4-origen-actual')).toContainText('Entrada del campus');

    const biblioteca = await page
      .locator('[data-testid="p5-destino-select"] option', { hasText: /^Biblioteca$/ })
      .getAttribute('value');
    await page.getByTestId('p5-destino-select').selectOption(biblioteca as string);
    await page.getByTestId('p5-ir').click();

    await expect(page.getByTestId('p5-resumen')).toBeVisible();
    await expect(page.getByTestId('p5-distancia')).toHaveText(/\d+ m/);
  });
});

test.describe('HU-04 · sin permiso de geolocalización', () => {
  test.use({ permissions: [] });

  test('CA2: si niego el permiso puedo elegir mi origen desde la lista', async ({ page, context }) => {
    await context.setGeolocation(ENTRADA);
    await abrir(page);

    await page.getByTestId('p4-usar-gps').click();
    await expect(page.getByTestId('p4-mensaje')).toContainText('Elige tu origen manualmente');

    const valor = await page
      .locator('[data-testid="p4-origen-select"] option', { hasText: 'Puerta Biblioteca' })
      .getAttribute('value');
    await page.getByTestId('p4-origen-select').selectOption(valor as string);

    await expect(page.getByTestId('p4-origen-actual')).toContainText('Puerta Biblioteca');
    await expect(page.getByTestId('p4-origen-actual')).toContainText('(manual)');
    await expect(page.getByTestId('p4-mensaje')).toBeHidden();
  });
});
