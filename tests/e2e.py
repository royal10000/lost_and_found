"""Run against a locally served app using an isolated *_test database.
Requires Python requests and the mysql CLI. See README.md for invocation.
"""
import base64
import os
from pathlib import Path
import re
import subprocess
import time
import requests

ROOT = Path(__file__).resolve().parents[1]
BASE = os.environ.get('TEST_BASE_URL', 'http://127.0.0.1:8093')
DB = os.environ.get('DB_NAME', 'lost_found_oop_test')
assert DB.endswith('_test') and re.fullmatch(r'[A-Za-z0-9_]+', DB), 'Use a dedicated *_test database'
MYSQL = os.environ.get('MYSQL_BIN', r'C:\xampp\mysql\bin\mysql.exe')
PREFIX = 'e2e' + str(time.time_ns())
PASSWORD = 'TestPassword123!'
checks = 0
uploads_before = set((ROOT / 'public/uploads').rglob('*'))


def sql(statement):
    command = [MYSQL, '--protocol=tcp', '-h', os.environ.get('DB_HOST', '127.0.0.1'),
               '-P', os.environ.get('DB_PORT', '3307'), '-u', os.environ.get('DB_USER', 'root'),
               '--batch', '--skip-column-names', DB, '-e', statement]
    return subprocess.check_output(command, text=True, encoding='utf-8').strip()


def check(condition, message):
    global checks
    assert condition, message
    checks += 1
    print('PASS:', message)


def request(session, method, path, **kwargs):
    response = session.request(method, BASE + path, timeout=15, **kwargs)
    assert not re.search(r'(Fatal error|Warning:|Parse error|Deprecated:)', response.text), (path, response.text[:1000])
    return response


def token(session, path):
    response = request(session, 'GET', path)
    match = re.search(r'name="csrf_token" value="([a-f0-9]+)"|name="csrf-token" content="([a-f0-9]+)"', response.text)
    assert match, path
    return next(x for x in match.groups() if x)


def signup(session, suffix):
    name = PREFIX + suffix
    response = request(session, 'POST', '/public/signup.php', data={
        'csrf_token': token(session, '/public/signup.php'), 'username': name,
        'email': name + '@example.test', 'password': PASSWORD, 'cPassword': PASSWORD, 'term': 'on'})
    check('registered=1' in response.url, 'signup ' + suffix)
    return int(sql("SELECT id FROM users WHERE username = '" + name + "'")), name + '@example.test'


def login(session, email):
    return request(session, 'POST', '/public/login.php', data={
        'csrf_token': token(session, '/public/login.php'), 'email': email, 'password': PASSWORD})


guest, owner, other, admin = [requests.Session() for _ in range(4)]
try:
    for page in ['/', '/public/index.php', '/public/items.php', '/public/lost_item.php', '/public/found_item.php', '/public/contact.php']:
        check(request(guest, 'GET', page).status_code == 200, 'public page ' + page)
    check('/public/login.php' in request(guest, 'GET', '/admin/index.php').url, 'guest cannot access admin')
    uid, email = signup(owner, 'u')
    oid, other_email = signup(other, 'o')
    aid, admin_email = signup(admin, 'a')
    sql(f'UPDATE users SET isAdmin=1 WHERE id={aid}')
    check('/public/index.php' in login(owner, email).url, 'user login')
    login(other, other_email)
    check('/admin/index.php' in login(admin, admin_email).url, 'admin login and redirect')
    check(request(owner, 'GET', '/admin/index.php').status_code == 403, 'normal user denied admin')
    for page in ['index', 'reports', 'approved', 'rejected', 'claim', 'user', 'category']:
        check(request(admin, 'GET', '/admin/' + page + '.php').status_code == 200, 'admin page ' + page)
    admin_token = token(admin, '/admin/category.php')
    category_name = PREFIX + 'category'
    request(admin, 'POST', '/admin/category.php', data={'action': 'create', 'categoryName': category_name, 'csrf_token': admin_token})
    cid = int(sql(f"SELECT id FROM category WHERE categoryName='{category_name}'"))
    check(cid > 0, 'create category')
    request(admin, 'POST', '/admin/category.php', data={'action': 'update', 'id': cid, 'categoryName': category_name + 'x', 'csrf_token': admin_token})
    check(sql(f'SELECT categoryName FROM category WHERE id={cid}') == category_name + 'x', 'edit category')
    check(request(admin, 'POST', '/admin/category.php', data={'action': 'delete', 'id': cid}).status_code == 403, 'admin mutation requires CSRF')

    from datetime import datetime
    from zoneinfo import ZoneInfo
    form = {'csrf_token': token(owner, '/public/report.php'), 'report_type': 'lost',
            'title': PREFIX + ' wallet', 'category': str(cid), 'description': 'Black wallet with a blue zipper',
            'location': 'Campus library', 'date': datetime.now(ZoneInfo('Asia/Seoul')).strftime('%Y-%m-%d'),
            'contact': '01012345678'}
    check(request(owner, 'POST', '/public/report.php', data={**form, 'csrf_token': 'bad'}).status_code == 403, 'report requires CSRF')
    response = request(owner, 'POST', '/public/report.php', data={**form, 'date': '1900-01-01'})
    check('Choose a valid date' in response.text, 'invalid report date rejected')
    response = request(owner, 'POST', '/public/report.php', data=form, files={'image': ('evil.php', b'<?php echo 123;', 'application/x-php')})
    check('Unable to submit' in response.text and sql(f'SELECT COUNT(*) FROM reports WHERE user_id={uid}') == '0', 'non-image upload rejected')
    # Valid image with an executable original extension must still be stored as an image.
    png = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aXioAAAAASUVORK5CYII=') + PREFIX.encode()
    for n in range(2):
        response = request(owner, 'POST', '/public/report.php', data={**form, 'title': form['title'] + str(n)}, files={'image': ('photo.php', png, 'image/png')})
        check('report=submitted' in response.url, 'submit report with image ' + str(n))
    ids = [int(x) for x in sql(f'SELECT id FROM reports WHERE user_id={uid} ORDER BY id').splitlines()]
    rid, second = ids
    image_id = int(sql(f'SELECT image_id FROM reports WHERE id={rid}'))
    filename = sql(f'SELECT filename FROM images WHERE id={image_id}')
    check(filename.endswith('.png') and not filename.endswith('.php'), 'upload extension derived from image type')
    check(sql(f'SELECT image_count FROM images WHERE id={image_id}') == '2', 'identical uploads share image reference')
    check(request(guest, 'GET', f'/public/item_detail.php?id={rid}').status_code == 404, 'pending report hidden publicly')
    check(request(other, 'GET', f'/public/report_detail.php?id={rid}').status_code == 404, 'owner details isolated')
    response = request(other, 'POST', '/public/delete_report.php', data={'id': rid, 'csrf_token': token(other, '/public/profile.php')})
    check('delete=failed' in response.url, 'other user cannot delete report')
    response = request(admin, 'POST', '/admin/reports.php', data={'id': rid, 'status': 'approved', 'changeReportStatus': '1', 'csrf_token': admin_token})
    check(response.json()['success'], 'approve pending report')
    detail = request(guest, 'GET', f'/public/item_detail.php?id={rid}')
    check(detail.status_code == 200 and 'tel:01012345678' in detail.text, 'approved details expose reporter contact')
    check(form['title'] in request(guest, 'GET', '/public/items.php?search=' + PREFIX).text, 'approved report found in search')
    check(request(guest, 'GET', '/public/uploads/images/' + filename).content == png, 'uploaded image served')
    response = request(admin, 'POST', '/admin/approved.php', data={'id': rid, 'status': 'claimed', 'changeReportStatus': '1', 'csrf_token': admin_token})
    check(response.json()['success'] and sql(f'SELECT status FROM reports WHERE id={rid}') == 'claimed', 'claim approved report')
    check(request(guest, 'GET', f'/public/item_detail.php?id={rid}').status_code == 404, 'claimed report removed from public listing')
    response = request(admin, 'POST', '/admin/reports.php', data={'id': rid, 'status': 'approved', 'changeReportStatus': '1', 'csrf_token': admin_token})
    check(not response.json()['success'], 'invalid reverse status transition rejected')
    response = request(admin, 'POST', f'/admin/single.php?id={second}', data={'id': second, 'status': 'rejected', 'changeReportStatus': '1', 'csrf_token': admin_token})
    check(sql(f'SELECT status FROM reports WHERE id={second}') == 'rejected', 'reject using detail form')
    request(admin, 'POST', '/admin/category.php', data={'action': 'delete', 'id': cid, 'csrf_token': admin_token})
    check(sql(f'SELECT COUNT(*) FROM category WHERE id={cid}') == '1', 'in-use category cannot be deleted')
    for n, report_id in enumerate(ids):
        response = request(owner, 'POST', '/public/delete_report.php', data={'id': report_id, 'csrf_token': form['csrf_token']})
        check('delete=success' in response.url, 'delete own report ' + str(n))
        check((ROOT / 'public/uploads/images' / filename).exists() == (n == 0), 'shared file retained until last reference ' + str(n))
    check(sql(f'SELECT COUNT(*) FROM images WHERE id={image_id}') == '0', 'last image reference removed')
    request(admin, 'POST', '/admin/category.php', data={'action': 'delete', 'id': cid, 'csrf_token': admin_token})
    check(sql(f'SELECT COUNT(*) FROM category WHERE id={cid}') == '0', 'delete unused category')
    response = request(owner, 'POST', '/public/profile.php', data={'csrf_token': token(owner, '/public/profile.php')}, files={'profile_image': ('avatar.php', png, 'image/png')})
    check('Your profile image has been updated.' in response.text, 'profile image update')
    check(sql(f'SELECT profile_image FROM users WHERE id={uid}').endswith('.png'), 'profile upload extension safe')
    response = request(admin, 'POST', '/admin/user.php', data={'toggle': '1', 'id': oid, 'column': 'isActive', 'value': '0', 'csrf_token': admin_token})
    check(response.json()['success'] and sql(f'SELECT isActive FROM users WHERE id={oid}') == '0', 'disable account via AJAX')
    check('/public/login.php' in request(other, 'GET', '/public/profile.php').url, 'disabled existing session revoked')
    check('Email or password is incorrect.' in login(other, other_email).text, 'disabled account cannot log in')
    request(admin, 'POST', '/admin/user.php', data={'toggle': '1', 'id': oid, 'column': 'isActive', 'value': '1', 'csrf_token': admin_token})
    check('/public/index.php' in login(other, other_email).url, 'reactivated account can log in')
    request(admin, 'POST', '/admin/user.php', data={'toggle': '1', 'id': oid, 'column': 'isAdmin', 'value': '1', 'csrf_token': admin_token})
    check(request(other, 'GET', '/admin/index.php').status_code == 200, 'promoted existing session gains admin')
    request(admin, 'POST', '/admin/user.php', data={'toggle': '1', 'id': oid, 'column': 'isAdmin', 'value': '0', 'csrf_token': admin_token})
    check(request(other, 'GET', '/admin/index.php').status_code == 403, 'demoted existing session loses admin')
    response = request(admin, 'POST', '/admin/user.php', data={'toggle': '1', 'id': aid, 'column': 'isActive', 'value': '0', 'csrf_token': admin_token})
    check(not response.json()['success'], 'admin cannot disable own account')
    for route in ['/admin/user.php?page=-1', '/admin/reports.php?page=99999', '/public/items.php?page=-1', '/public/item_detail.php?id=999999']:
        check(request(admin, 'GET', route).status_code in (200, 404), 'pagination/missing item ' + route)
    request(owner, 'GET', '/public/logout.php')
    check('/public/login.php' in request(owner, 'GET', '/public/profile.php').url, 'logout invalidates session')
    print(f'Completed {checks} HTTP/database checks.')
finally:
    # Only fixtures owned by this run are removed; never reset an existing database.
    sql(f"DELETE FROM reports WHERE user_id IN (SELECT id FROM users WHERE username LIKE '{PREFIX}%')")
    sql(f"DELETE FROM users WHERE username LIKE '{PREFIX}%'")
    sql(f"DELETE FROM category WHERE categoryName LIKE '{PREFIX}%'")
    # Unique files created by this isolated run; tracked/pre-existing uploads stay untouched.
    for path in set((ROOT / 'public/uploads').rglob('*')) - uploads_before:
        if path.is_file() and path.suffix in {'.png', '.jpg', '.gif', '.webp'}:
            sql("DELETE FROM images WHERE filename='" + path.name + "' AND NOT EXISTS (SELECT 1 FROM reports WHERE reports.image_id=images.id)")
            path.unlink()

