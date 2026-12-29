"""Teste funksionale për Restaurant Review Blog (CRUD, moderimi, mesatarja, qasja, ngarkimi, siguria)."""
import io
import re
import subprocess
import sys

import requests
from PIL import Image

B = sys.argv[1].rstrip('/')
results = []


def check(name, ok, detail=''):
    results.append((name, bool(ok)))
    print(('PASS ' if ok else 'FAIL ') + name + (f'  [{detail}]' if detail and not ok else ''))


def sql(query):
    out = subprocess.run(['mysql', '-uroot', '--default-character-set=utf8mb4', '-N', '-B',
                          'restaurant_review_db', '-e', query], capture_output=True, text=True)
    return out.stdout.strip()


def token(session, path):
    html = session.get(f'{B}/{path}').text
    m = re.search(r'name="csrf_token" value="([a-f0-9]+)"', html)
    return m.group(1) if m else ''


def post(session, path, data, files=None, page=None):
    data = dict(data)
    data.setdefault('csrf_token', token(session, page or path))
    return session.post(f'{B}/{path}', data=data, files=files, allow_redirects=True)


def login(email, password):
    s = requests.Session()
    r = post(s, 'login.php', {'email': email, 'password': password})
    return s, r


def image_bytes(fmt, size=(400, 300)):
    buf = io.BytesIO()
    Image.new('RGB', size, (120, 30, 50)).save(buf, fmt)
    return buf.getvalue()


# 1. Regjistrimi dhe hyrja
guest = requests.Session()
r = post(guest, 'register.php', {'name': 'Test Përdorues', 'email': 'Test@Demo.test',
                                  'password': 'mal-lum-dimer-42', 'password_confirm': 'mal-lum-dimer-42', 'terms': '1'})
check('Regjistrimi krijon llogari dhe e kyç përdoruesin', 'Test Përdorues' in r.text and 'Vlerësimet e mia' in r.text)
check('Regjistrimi publik krijon vetëm rolin user', sql("SELECT role FROM users WHERE email='test@demo.test'") == 'user')
check('Fjalëkalimi ruhet si hash', sql("SELECT password FROM users WHERE email='test@demo.test'").startswith('$2y$'))
s2 = requests.Session()
r = post(s2, 'register.php', {'name': 'Dikush', 'email': 'test@demo.test', 'password': 'mal-lum-dimer-42', 'password_confirm': 'mal-lum-dimer-42', 'terms': '1'})
check('Email-i i përsëritur refuzohet', 'Ekziston tashmë një llogari me këtë email.' in r.text)
r = post(s2, 'register.php', {'name': 'Dikush', 'email': 'tjeter@demo.test', 'password': 'shkurt', 'password_confirm': 'shkurt', 'terms': '1'})
check('Fjalëkalimi i shkurtër refuzohet', 'së paku 8 shenja' in r.text)
r = post(s2, 'register.php', {'name': 'Dikush', 'email': 'jo-email', 'password': 'mal-lum-dimer-42', 'password_confirm': 'mal-lum-dimer-42', 'terms': '1'})
check('Email-i i pavlefshëm refuzohet', 'email të vlefshme' in r.text)
r = post(s2, 'register.php', {'name': 'Dikush', 'email': 'admin2@demo.test', 'password': 'mal-lum-dimer-42',
                              'password_confirm': 'mal-lum-dimer-42', 'terms': '1', 'role': 'admin'})
check('Fusha "role" e shtuar në formular injorohet', sql("SELECT role FROM users WHERE email='admin2@demo.test'") == 'user')

_, r = login('admin@demo.test', 'gabim')
check('Fjalëkalimi i gabuar refuzohet', 'Email-i ose fjalëkalimi është i gabuar.' in r.text)
admin, r = login('admin@demo.test', 'Admin123!')
check('Admini hyn dhe shkon te paneli', r.url.endswith('/admin/index.php') and 'Vlerësime në pritje' in r.text)
user, r = login('test@demo.test', 'mal-lum-dimer-42')
check('Përdoruesi hyn dhe shkon te portali', r.url.endswith('/index.php'))
arta, _ = login('arta@demo.test', 'User123!')

# 2. Qasja e paautorizuar
anon = requests.Session()
r = anon.get(f'{B}/admin/index.php', allow_redirects=False)
check('Vizitori pa llogari dërgohet te hyrja nga paneli', r.status_code == 302 and 'login.php' in r.headers.get('Location', ''))
r = user.get(f'{B}/admin/restaurants.php')
check('Përdoruesi i thjeshtë merr 403 te paneli i adminit', r.status_code == 403)
pending_id = sql("SELECT id FROM reviews WHERE status='pending' LIMIT 1")
r = post(user, 'admin/reviews.php', {'id': pending_id, 'status': 'approved'}, page='index.php')
check('Përdoruesi nuk mund të miratojë vlerësime', r.status_code == 403
      and sql(f"SELECT status FROM reviews WHERE id={pending_id}") == 'pending')
r = user.post(f'{B}/restaurant.php?id=8', data={'rating': 5, 'comment': 'Pa token CSRF fare këtu.'})
check('Kërkesa pa token CSRF refuzohet (403)', r.status_code == 403)
r = anon.get(f'{B}/post.php?id=4')
check('Draftet nuk shihen nga vizitorët (404)', r.status_code == 404)
check('Draftet nuk listohen në blog', 'Peshku i Liqenit hap sezonin' not in anon.get(f'{B}/blog.php').text)
r = admin.get(f'{B}/post.php?id=4')
check('Admini mund ta parashikojë draftin', r.status_code == 200 and 'Ky artikull është draft' in r.text)
r = anon.get(f'{B}/logout.php')
check('Dalja me GET nuk e nxjerr përdoruesin', 'Vlerësimet e mia' in user.get(f'{B}/index.php').text)

# 3. Vlerësimet: krijimi, validimi, një për përdorues, ndryshimi -> në pritje
r = post(user, 'restaurant.php?id=8', {'rating': 0, 'comment': 'Koment mjaft i gjatë.'})
check('Vlerësimi me 0 yje refuzohet', 'Zgjidh nga 1 deri në 5 yje.' in r.text)
r = post(user, 'restaurant.php?id=8', {'rating': 6, 'comment': 'Koment mjaft i gjatë.'})
check('Vlerësimi me 6 yje refuzohet', 'Zgjidh nga 1 deri në 5 yje.' in r.text)
r = post(user, 'restaurant.php?id=8', {'rating': 'abc', 'comment': 'Koment mjaft i gjatë.'})
check('Vlerësimi me tekst në vend të numrit refuzohet', 'Zgjidh nga 1 deri në 5 yje.' in r.text)
r = post(user, 'restaurant.php?id=8', {'rating': 4, 'comment': 'shkurt'})
check('Komenti i shkurtër refuzohet', 'së paku 10 shenja' in r.text)
r = post(user, 'restaurant.php?id=8', {'rating': 5, 'comment': '<script>alert(1)</script> Peshk shumë i mirë!'})
check('Vlerësimi i ri ruhet si "në pritje"', sql("SELECT status FROM reviews WHERE restaurant_id=8") == 'pending')
check('Vlerësimi në pritje nuk shfaqet publikisht', 'Ende nuk ka vlerësime të miratuara' in anon.get(f'{B}/restaurant.php?id=8').text)
post(user, 'restaurant.php?id=8', {'rating': 4, 'comment': 'Dërgim i dytë për të njëjtin restorant.'})
check('Vetëm një vlerësim për përdorues për restorant', sql("SELECT COUNT(*) FROM reviews WHERE restaurant_id=8") == '1')
rid = sql("SELECT id FROM reviews WHERE restaurant_id=8")
post(admin, 'admin/reviews.php', {'id': rid, 'status': 'approved'}, page='admin/reviews.php')
page = anon.get(f'{B}/restaurant.php?id=8').text
check('Pas miratimit vlerësimi shfaqet publikisht', 'Dërgim i dytë për të njëjtin restorant.' in page)
check('Mesatarja llogaritet automatikisht (4,0)', '<span class="big">4,0</span>' in page)
post(arta, 'restaurant.php?id=8', {'rating': 1, 'comment': 'Shërbim shumë i ngadaltë sot.'})
aid = sql("SELECT id FROM reviews WHERE restaurant_id=8 AND user_id=2")
post(admin, 'admin/reviews.php', {'id': aid, 'status': 'approved'}, page='admin/reviews.php')
check('Mesatarja përditësohet me vlerësimin e dytë (2,5)', '<span class="big">2,5</span>' in anon.get(f'{B}/restaurant.php?id=8').text)
post(user, 'restaurant.php?id=8', {'rating': 5, 'comment': '<script>alert(1)</script> E ndryshova mendimin.'})
check('Ndryshimi e kthen vlerësimin në pritje', sql(f"SELECT status FROM reviews WHERE id={rid}") == 'pending')
page = anon.get(f'{B}/restaurant.php?id=8').text
check('Mesatarja përjashton vlerësimin në pritje (1,0)', '<span class="big">1,0</span>' in page)
post(admin, 'admin/reviews.php', {'id': rid, 'status': 'approved'}, page='admin/reviews.php')
page = anon.get(f'{B}/restaurant.php?id=8').text
check('Teksti shfaqet i escape-uar (pa XSS)', '&lt;script&gt;alert(1)&lt;/script&gt;' in page and '<script>alert(1)' not in page)
check('Mesatarja pas miratimit të ndryshimit (3,0)', '<span class="big">3,0</span>' in page)
sql_avg = sql("SELECT ROUND(AVG(rating),1) FROM reviews WHERE restaurant_id=8 AND status='approved'")
check('Mesatarja në faqe përputhet me SQL AVG', sql_avg == '3.0', sql_avg)
post(admin, 'admin/reviews.php', {'id': aid, 'status': 'rejected'}, page='admin/reviews.php')
page = anon.get(f'{B}/restaurant.php?id=8').text
check('Vlerësimi i refuzuar zhduket nga faqja dhe mesatarja', 'Shërbim shumë i ngadaltë' not in page and '<span class="big">5,0</span>' in page)

# 4. Pronësia: përdoruesi prek vetëm vlerësimet e veta
r = user.get(f'{B}/review_delete.php?id={aid}')
check('Përdoruesi nuk e sheh faqen e fshirjes së vlerësimit të huaj', r.status_code == 404)
r = post(user, 'review_delete.php', {'id': aid}, page='index.php')
check('Përdoruesi nuk e fshin vlerësimin e huaj', r.status_code == 404 and sql(f"SELECT COUNT(*) FROM reviews WHERE id={aid}") == '1')
r = post(user, 'review_delete.php', {'id': rid}, page=f'review_delete.php?id={rid}')
check('Përdoruesi e fshin vlerësimin e vet', sql(f"SELECT COUNT(*) FROM reviews WHERE id={rid}") == '0')
check('Admini nuk mund të lërë vlerësim', post(admin, 'restaurant.php?id=8', {'rating': 5, 'comment': 'Admin provon vlerësim.'}).status_code == 403)

# 5. Kategoritë CRUD
post(admin, 'admin/categories.php', {'action': 'add', 'name': 'Vegjetariane'})
cid = sql("SELECT id FROM categories WHERE name='Vegjetariane'")
check('Kategoria shtohet', cid != '')
r = post(admin, 'admin/categories.php', {'action': 'add', 'name': 'vegjetariane'})
check('Kategoria e përsëritur refuzohet', 'Ekziston tashmë një kategori me këtë emër.' in r.text)
post(admin, 'admin/categories.php', {'action': 'rename', 'id': cid, 'name': 'Vegane & vegjetariane'})
check('Kategoria riemërtohet', sql(f"SELECT name FROM categories WHERE id={cid}") == 'Vegane & vegjetariane')
r = post(admin, 'admin/categories.php', {'action': 'delete', 'id': 1})
check('Kategoria me restorante nuk fshihet', 'nuk mund të fshihet' in r.text and sql("SELECT COUNT(*) FROM categories WHERE id=1") == '1')

# 6. Restorantet CRUD me foto
form = {'name': 'Bar Test', 'category_id': cid, 'city': 'Ferizaj', 'address': 'Rr. e Provës 1',
        'description': 'Përshkrim provë për restorantin e ri, mjaft i gjatë.'}
r = post(admin, 'admin/restaurant_form.php', form, files={'image': ('foto.png', image_bytes('PNG'), 'image/png')})
new = sql("SELECT id, image FROM restaurants WHERE name='Bar Test'").split('\t')
check('Restoranti shtohet me foto PNG', len(new) == 2 and new[1].endswith('.png'))
nid, img = new
check('Fotoja ruhet në dosjen uploads', anon.get(f'{B}/uploads/restaurants/{img}').status_code == 200)
r = post(admin, f'admin/restaurant_form.php?id={nid}', form, files={'image': ('foto.jpg', b'<?php echo 1; ?>', 'image/jpeg')})
check('Skedari jo-foto me emër .jpg refuzohet', 'duhet të jetë JPG ose PNG' in r.text)
r = post(admin, f'admin/restaurant_form.php?id={nid}', form, files={'image': ('foto.gif', image_bytes('GIF'), 'image/gif')})
check('Fotoja GIF refuzohet (vetëm JPG/PNG)', 'duhet të jetë JPG ose PNG' in r.text)
big = image_bytes('PNG') + b'0' * (5 * 1024 * 1024)
r = post(admin, f'admin/restaurant_form.php?id={nid}', form, files={'image': ('e-madhe.png', big, 'image/png')})
check('Fotoja mbi 5 MB refuzohet', 'më së shumti 5 MB' in r.text or 'kalon kufirin e serverit' in r.text)
r = post(admin, f'admin/restaurant_form.php?id={nid}', {**form, 'description': 'shkurt'})
check('Përshkrimi i shkurtër refuzohet', '20 deri në 3000 shenja' in r.text)
post(admin, f'admin/restaurant_form.php?id={nid}', {**form, 'city': 'Gjilan'}, files={'image': ('re.jpg', image_bytes('JPEG'), 'image/jpeg')})
img2 = sql(f"SELECT image FROM restaurants WHERE id={nid}")
check('Restoranti ndryshohet dhe fotoja zëvendësohet', sql(f"SELECT city FROM restaurants WHERE id={nid}") == 'Gjilan' and img2.endswith('.jpg'))
check('Fotoja e vjetër fshihet nga disku', anon.get(f'{B}/uploads/restaurants/{img}').status_code == 404)
post(admin, f'admin/restaurant_form.php?id={nid}', {**form, 'remove_image': '1'})
check('Fotoja hiqet me "Hiq foton"', sql(f"SELECT IFNULL(image,'NULL') FROM restaurants WHERE id={nid}") == 'NULL')
post(user, f'restaurant.php?id={nid}', {'rating': 4, 'comment': 'Vlerësim për restorantin e ri.'})
r = post(admin, 'admin/restaurant_delete.php', {'id': 1}, page='admin/restaurant_delete.php?id=1')
check('Restoranti me artikuj blogu nuk fshihet', sql("SELECT COUNT(*) FROM restaurants WHERE id=1") == '1')
post(admin, 'admin/restaurant_delete.php', {'id': nid}, page=f'admin/restaurant_delete.php?id={nid}')
check('Restoranti fshihet dhe vlerësimet e tij fshihen (CASCADE)',
      sql(f"SELECT COUNT(*) FROM restaurants WHERE id={nid}") == '0' and sql(f"SELECT COUNT(*) FROM reviews WHERE restaurant_id={nid}") == '0')
post(admin, 'admin/categories.php', {'action': 'delete', 'id': cid})
check('Kategoria bosh fshihet', sql(f"SELECT COUNT(*) FROM categories WHERE id={cid}") == '0')

# 7. Blogu CRUD dhe publikimi
post(admin, 'admin/post_form.php', {'restaurant_id': 3, 'title': 'Artikull provë', 'status': 'draft',
                                     'content': 'Përmbajtje provë për artikullin e blogut. ' * 3})
pid = sql("SELECT id FROM posts WHERE title='Artikull provë'")
check('Artikulli krijohet si draft', sql(f"SELECT status FROM posts WHERE id={pid}") == 'draft')
check('Drafti nuk shihet nga vizitori', anon.get(f'{B}/post.php?id={pid}').status_code == 404)
post(admin, 'admin/posts.php', {'id': pid, 'status': 'published'})
check('Publikimi e bën të dukshëm', anon.get(f'{B}/post.php?id={pid}').status_code == 200 and 'Artikull provë' in anon.get(f'{B}/blog.php').text)
post(admin, f'admin/post_form.php?id={pid}', {'restaurant_id': 3, 'title': 'Artikull provë i ndryshuar', 'status': 'published',
                                              'content': 'Përmbajtje e re provë për artikullin e blogut. ' * 3})
check('Artikulli ndryshohet', sql(f"SELECT title FROM posts WHERE id={pid}") == 'Artikull provë i ndryshuar')
r = post(admin, 'admin/post_form.php', {'restaurant_id': 3, 'title': 'Ab', 'status': 'published', 'content': 'shkurt'})
check('Artikulli me titull/përmbajtje të shkurtër refuzohet', '5 deri në 150 shenja' in r.text and '50 deri në 10000' in r.text)
post(admin, 'admin/post_delete.php', {'id': pid}, page=f'admin/post_delete.php?id={pid}')
check('Artikulli fshihet', sql(f"SELECT COUNT(*) FROM posts WHERE id={pid}") == '0')

# 8. Kërkimi, filtrimi dhe renditja
def names(query):
    return re.findall(r'<h2>([^<]+)</h2>', anon.get(f'{B}/index.php?{query}').text)

check('Kërkimi sipas emrit', names('q=gjyshes') == ['Oda e Gjyshes'])
check('Filtrimi sipas qytetit', sorted(names('city=Prizren')) == ['Furra e Gurit', 'Shtëpia e Bletës'])
check('Filtrimi sipas kategorisë', sorted(names('category=2')) == ['Furra e Gurit', 'Trattoria Kalaja'])
check('Filtrimi sipas vlerësimit (5 yje)', names('rating=5') == ['Kafe Qilimi'], names('rating=5'))
check('Renditja sipas popullaritetit', names('sort=popular')[0] == 'Oda e Gjyshes')
check('Karakteret % dhe _ në kërkim nuk prishin LIKE', names('q=%25') == [] and names('q=_') == [])

# 9. Paneli
dash = admin.get(f'{B}/admin/index.php').text
counts = re.findall(r'<span class="stat-value">(\d+)</span>', dash)
expected = [sql("SELECT COUNT(*) FROM restaurants"), sql("SELECT COUNT(*) FROM posts"),
            sql("SELECT COUNT(*) FROM users WHERE role='user'"), sql("SELECT COUNT(*) FROM reviews WHERE status='pending'")]
check('Paneli tregon numrat e saktë', counts == expected, f'{counts} vs {expected}')

# 10. Siguria e llogarisë dhe e faqes
def register(password, email, **extra):
    s = requests.Session()
    r = post(s, 'register.php', {'name': 'Provë Sigurie', 'email': email, 'password': password,
                                 'password_confirm': password, 'terms': '1', **extra})
    return s, r


def users(email):
    return sql(f"SELECT COUNT(*) FROM users WHERE email='{email}'")


for weak in ('Fjalekalimi1', 'siguria@demo.test', '11112222'):
    _, r = register(weak, 'siguria@demo.test')
    check(f'Fjalëkalimi i dobët "{weak}" refuzohet', 'gjendet lehtë' in r.text and users('siguria@demo.test') == '0')
_, r = register('deti-guri-hana-7', 'robot@demo.test', company_fax='123')
check('Roboti që e plotëson fushën e fshehur refuzohet', r.status_code == 400 and users('robot@demo.test') == '0')

phone, _ = register('deti-guri-hana-7', 'siguria@demo.test')
laptop, _ = login('siguria@demo.test', 'deti-guri-hana-7')
post(phone, 'restaurant.php?id=2', {'rating': 5, 'comment': 'Vlerësim që fshihet me llogarinë.'})
change = {'action': 'password', 'password': 'bora-plisi-era-9', 'password_confirm': 'bora-plisi-era-9'}
r = post(phone, 'account.php', {**change, 'current_password': 'gabim-gabim'})
check('Ndërrimi i fjalëkalimit kërkon të tanishmin', 'nuk është i saktë' in r.text)
r = post(phone, 'account.php', {**change, 'current_password': 'deti-guri-hana-7'})
check('Fjalëkalimi ndërrohet dhe pajisja mbetet e kyçur', 'Fjalëkalimi u ndryshua' in r.text)
check('Pajisjet tjera nxirren jashtë pas ndërrimit', laptop.get(f'{B}/account.php', allow_redirects=False).status_code == 302)
check('Fjalëkalimi i vjetër nuk vlen më', 'është i gabuar' in login('siguria@demo.test', 'deti-guri-hana-7')[1].text)
r = post(phone, 'account.php', {'action': 'delete', 'current_password': 'deti-guri-hana-7'})
check('Fshirja e llogarisë kërkon fjalëkalimin', 'nuk është i saktë' in r.text and users('siguria@demo.test') == '1')
r = post(phone, 'account.php', {'action': 'delete', 'current_password': 'bora-plisi-era-9'})
check('Llogaria fshihet bashkë me vlerësimet', 'u fshinë përgjithmonë' in r.text and users('siguria@demo.test') == '0'
      and sql("SELECT COUNT(*) FROM reviews WHERE comment='Vlerësim që fshihet me llogarinë.'") == '0')

for _ in range(8):
    login('blerim@demo.test', 'gabim-gabim')
check('Pas 8 provave të gabuara hyrja bllokohet', 'Shumë prova të gabuara' in login('blerim@demo.test', 'User123!')[1].text)

public = ['index.php', 'restaurant.php?id=1', 'blog.php', 'post.php?id=1', 'login.php', 'register.php', 'kushtet.php',
          'privatesia.php', 'cookies.php']
private = ['index.php', 'restaurants.php', 'restaurant_form.php?id=1', 'categories.php', 'reviews.php', 'posts.php', 'link.php']
pages = [anon.get(f'{B}/{p}') for p in public] + [admin.get(f'{B}/admin/{p}') for p in private]
check('Asnjë faqe nuk ka stil ose skript brenda HTML-së', all(
    p.status_code == 200 and not re.search(r'\sstyle=|<style|<script(?! src=)|\son[a-z]+=', p.text) for p in pages))
check('Çdo faqe ka politikën e rreptë CSP', all(
    "default-src 'none'" in p.headers.get('Content-Security-Policy', '')
    and 'unsafe-inline' not in p.headers['Content-Security-Policy']
    and p.headers.get('X-Content-Type-Options') == 'nosniff' for p in pages))
check('Serveri nuk e tregon versionin e PHP-së', all('X-Powered-By' not in p.headers for p in pages))

# 11. Dalja
post(user, 'logout.php', {}, page='index.php')
r = user.get(f'{B}/my_reviews.php', allow_redirects=False)
check('Pas daljes faqet private kërkojnë hyrje', r.status_code == 302)

failed = [n for n, ok in results if not ok]
print(f'\n{len(results) - len(failed)}/{len(results)} teste kaluan')
sys.exit(1 if failed else 0)
