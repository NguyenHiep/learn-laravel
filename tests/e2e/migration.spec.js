const fs = require('node:fs')
const path = require('node:path')
const { test, expect } = require('@playwright/test')

// When `npm run dev` is running, Laravel serves assets from the Vite dev server in public/hot.
const hotFile = path.join(__dirname, '../../public/hot')
const viteDevOrigin = fs.existsSync(hotFile) ? new URL(fs.readFileSync(hotFile, 'utf8').trim()).origin : null

const email = 'devqa.admin@example.test'
const password = 'DevQA-Laravel13!'
const serverErrors = new WeakMap()

async function login(page) {
  await page.goto('/manage/login')
  await page.locator('input[name=email]').fill(email)
  await page.locator('input[name=password]').fill(password)
  await page.locator('button[name=btnLogin]').click()
  await expect(page).toHaveURL(/\/manage$/)
}

test.beforeEach(async ({ page, baseURL }) => {
  const errors = []
  serverErrors.set(page, errors)
  page.on('response', response => {
    if (new URL(response.url()).origin === new URL(baseURL).origin && response.status() >= 500) {
      errors.push(`${response.status()} ${response.url()}`)
    }
  })
  // External fonts, analytics and reCAPTCHA are not part of offline migration QA.
  await page.route('**/*', route => {
    const url = new URL(route.request().url())
    return url.origin === new URL(baseURL).origin || url.origin === viteDevOrigin
      ? route.continue()
      : route.fulfill({ status: 204, body: '' })
  })
})

test.afterEach(async ({ page }) => {
  expect(serverErrors.get(page)).toEqual([])
})

test('storefront pages, images and responsive layout', async ({ page }, testInfo) => {
  const errors = []
  page.on('pageerror', error => errors.push(error.message))
  for (const path of ['/', '/san-pham', '/tin-tuc', '/lien-he', '/tim-kiem?q=ao']) {
    const response = await page.goto(path)
    expect(response.status(), path).toBe(200)
    await expect(page.locator('body')).not.toContainText('Stack trace')
  }
  await page.goto('/')
  await page.evaluate(async () => {
    for (let y = 0; y < document.body.scrollHeight; y += 500) {
      window.scrollTo(0, y)
      await new Promise(resolve => setTimeout(resolve, 70))
    }
    window.scrollTo(0, 0)
  })
  await expect.poll(() => page.evaluate(() => [...document.images].filter(image =>
    image.getBoundingClientRect().width > 0 && image.currentSrc && (!image.complete || image.naturalWidth === 0)
  ).map(image => image.currentSrc))).toEqual([])
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)
  await page.screenshot({ path: testInfo.outputPath('home.png'), fullPage: true })
  expect(errors).toEqual([])
})

test('administrator login, DataTables and converted edit forms', async ({ page, baseURL }) => {
  const errors = []
  page.on('pageerror', error => errors.push(error.message))
  page.on('response', response => {
    if (new URL(response.url()).origin === new URL(baseURL).origin && response.status() === 404) {
      errors.push(`404 ${response.url()}`)
    }
  })
  await login(page)
  await expect.poll(() => page.evaluate(() => window.jQuery && jQuery.fn.jquery)).toBe('1.11.3')
  const data = page.waitForResponse(response =>
    response.url().includes('/manage/products?') && response.request().headers()['x-requested-with'] === 'XMLHttpRequest')
  await page.goto('/manage/products')
  const table = await (await data).json()
  expect(table.recordsTotal).toBe(59)
  expect(table.data.length).toBeGreaterThan(0)
  await page.goto('/manage/products/1/edit')
  const form = page.locator('form[action$="/manage/products/1"]')
  await expect(form.locator('input[name=name]')).not.toHaveValue('')
  await expect(form.locator('input[name=status]:checked')).toHaveValue('1')
  await expect(form.locator('input[name=_method]')).toHaveValue('PATCH')
  await expect(form).toHaveAttribute('enctype', 'multipart/form-data')
  await page.goto('/manage/roles/1/edit')
  await expect(page.locator('input[name="permission[]"]:checked')).toHaveCount(65)
  expect(errors).toEqual([])
})

test('category create, image upload, edit and delete', async ({ page }, testInfo) => {
  await login(page)
  await page.goto('/manage/categories')
  const name = `QA ${testInfo.project.name} ${Date.now()}`
  const form = page.locator('form[action$="/manage/categories"]')
  await form.locator('input[name=name]').fill(name)
  await page.frameLocator('#description_ifr').locator('body').fill('Synthetic QA category')
  await form.locator('input[name=image]').setInputFiles({
    name: 'qa.png', mimeType: 'image/png',
    buffer: await page.screenshot({ clip: { x: 0, y: 0, width: 40, height: 40 } })
  })
  await form.locator('button[type=submit]').click()
  const row = page.locator('#DataTable_categories tbody tr').filter({ hasText: name })
  await expect(row).toHaveCount(1)
  await row.locator('a[href$="/edit"]').click()
  const edit = page.locator('form[action*="/manage/categories/"]')
  await expect(edit.locator('input[name=name]')).toHaveValue(name)
  await edit.locator('input[name=name]').fill(name + ' edited')
  await edit.locator('button[type=submit]').click()
  const updated = page.locator('#DataTable_categories tbody tr').filter({ hasText: name + ' edited' })
  await expect(updated).toHaveCount(1)
  page.once('dialog', dialog => dialog.accept())
  const deleted = page.waitForResponse(response =>
    response.url().includes('/manage/categories/') && response.request().method() === 'DELETE')
  await updated.locator('.btn-delete').click()
  expect((await deleted).status()).toBe(200)
  await expect(updated).toHaveCount(0)
  await expect(page).toHaveURL(/\/manage\/categories$/)
})

test('cart notifications render product names as text', async ({ page }) => {
  const message = 'Added <img src=x onerror="window.__cartXss=true"> & Tea'
  await page.route('**/checkout/addtocart', route => route.fulfill({
    status: 200,
    contentType: 'application/json',
    body: JSON.stringify({ status: 'success', message, data: { quantity: 1 } })
  }))
  await page.goto('/san-pham')
  await page.locator('.mainproduct .divtext a.title').first().click()
  await expect(page.locator('#wrapper')).not.toHaveAttribute('v-cloak')
  await page.locator('button.add-to-cart').click()
  const notification = page.locator('#toast-container .toast-message')
  await expect(notification).toHaveText(message)
  await expect(notification.locator('img')).toHaveCount(0)
  expect(await page.evaluate(() => window.__cartXss)).toBeUndefined()
})

test('guest cart and checkout produce a confirmation', async ({ page }) => {
  await page.goto('/san-pham')
  await page.locator('.mainproduct .divtext a.title').first().click()
  await expect(page.locator('#wrapper')).not.toHaveAttribute('v-cloak')
  const added = page.waitForResponse(response => response.url().includes('/checkout/addtocart'))
  await page.locator('button.add-to-cart').click()
  expect((await (await added).json()).data.quantity).toBe(1)
  await expect(page.locator('.cart-count')).toHaveText('1')
  await page.goto('/gio-hang')
  await page.locator('button.btn-checkout').click()
  const billing = page.locator('.personal-information')
  await expect(billing.locator('input[type=text]').first()).toBeVisible()
  await expect(page.locator('#wrapper')).not.toHaveAttribute('v-cloak')
  await billing.locator('input[type=text]').first().fill('Playwright Demo Buyer')
  await billing.locator('input[type=email]').fill('playwright@example.test')
  await billing.locator('input[type=tel]').fill('0900000000')
  await billing.locator('input[type=text]').nth(1).fill('123 Demo Street')
  const provinces = page.waitForResponse(response =>
    response.request().method() === 'POST' && response.url().includes('state'))
  // database/sql/geography_vn_v1.sql: 34 provinces (code 1 = Hà Nội) -> wards (code 4 = Phường Ba Đình)
  await expect(billing.locator('select').first().locator('option')).toHaveCount(35)
  await billing.locator('select').first().selectOption({ label: 'Thành phố Hà Nội' })
  await provinces
  await expect(billing.locator('select').nth(1).locator('option', { hasText: 'Phường Ba Đình' })).toHaveCount(1)
  await billing.locator('select').nth(1).selectOption('4')
  await expect(billing.locator('input[type=text]').first()).toHaveValue('Playwright Demo Buyer')
  await page.locator('button.next-step[type=submit]:visible').click()
  await expect(page.locator('.text_billing_district')).toHaveText('Phường Ba Đình')
  await expect(page.locator('.text_billing_state')).toHaveText('Thành phố Hà Nội')
  const ordered = page.waitForResponse(response =>
    new URL(response.url()).pathname === '/dat-hang' && response.request().method() === 'POST')
  await page.locator('button.btn-checkout:visible').click()
  expect((await ordered).status()).toBe(200)
  await expect(page).toHaveURL(/\/dat-hang-thanh-cong$/)
})

test('invoice export returns PDF and CSRF protection remains active', async ({ page, request }) => {
  const rejected = await request.post('/manage/categories', { form: { name: 'Invalid request' } })
  expect(rejected.status()).toBe(419)
  await login(page)
  const pdf = await page.request.get('/manage/orders/1/invoice/pdf')
  expect(pdf.status()).toBe(200)
  expect(pdf.headers()['content-type']).toContain('application/pdf')
  expect((await pdf.body()).subarray(0, 5).toString()).toBe('%PDF-')
})
