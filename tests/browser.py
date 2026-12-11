from playwright.sync_api import sync_playwright
with sync_playwright() as p:
    b=p.chromium.launch(args=['--no-sandbox']); g=b.new_page(viewport={'width':1280,'height':900})
    g.goto('http://127.0.0.1:8098/product?product_id=1',wait_until='networkidle')
    g.fill('.rc-hours','8'); g.fill('.rc-price','0.30')
    t=[g.inner_text(s) for s in('.rc-month','.rc-day','.rc-kwh')]; print(t); assert t==['$23.11','$0.77','2.568']
    g.fill('.rc-hours','99'); assert g.inner_text('.rc-kwh')=='7.704'
    g.fill('.rc-hours','8'); g.locator('.running-cost').screenshot(path='box.png')
    g.locator('.running-cost').scroll_into_view_if_needed(); g.screenshot(path='page.png'); b.close()
