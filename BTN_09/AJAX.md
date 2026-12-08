# AJAX trong phát triển web

## Mục đích

AJAX là một kỹ thuật lập trình Web cho phép trình duyệt gửi và nhận dữ liệu từ máy chủ (Server) mà không cần tải lại toàn bộ trang Web.
Nói một cách dễ hiểu:
Khi bạn sử dụng một trang Web, chẳng hạn như nhập từ khóa vào ô tìm kiếm, trang Web có thể tự động hiển thị kết quả ngay bên dưới mà không cần tải lại trang. Đó chính là một ứng dụng của AJAX.

AJAX không phải ngôn ngữ hay thư viện, mà là cách kết hợp các công nghệ có sẵn:

- **JavaScript**: gửi yêu cầu và xử lý kết quả.
- **HTTP**: giao thức trao đổi dữ liệu với server.
- **JSON** (hoặc XML, HTML): định dạng dữ liệu server trả về. Hiện nay chủ yếu dùng JSON.
- **DOM**: dùng để cập nhật nội dung trang sau khi nhận dữ liệu.

Từ "Asynchronous" (bất đồng bộ) nghĩa là trình duyệt không bị đứng chờ server; người dùng vẫn cuộn trang và thao tác bình thường trong lúc yêu cầu đang xử lý.

## So sánh cách hoạt động

**Cách truyền thống (submit form):**

```
Người dùng bấm -> Trình duyệt gửi request -> Server trả TOÀN BỘ trang HTML -> Trang tải lại
```

**Với AJAX:**

```
Người dùng bấm -> JavaScript gửi request nền -> Server chỉ trả JSON -> JavaScript cập nhật đúng phần cần đổi
```
| Tiêu chí | Form thông thường | AJAX |
|---|---|---|
| Cách gửi dữ liệu | Trình duyệt submit form | JavaScript gọi `fetch()` |
| Server trả về | Cả trang HTML | Chỉ dữ liệu (thường là JSON) |
| Sau khi gửi | Trang tải lại, mất vị trí cuộn và nội dung đang nhập | Chỉ cập nhật phần cần thiết |
| Lượng dữ liệu truyền | Lớn | Nhỏ |

## Các cách viết AJAX

### 1. `XMLHttpRequest` (cách cũ)

```js
const xhr = new XMLHttpRequest();
xhr.open('GET', 'api/index.php?resource=students');
xhr.onload = function () {
  if (xhr.status === 200) {
    console.log(JSON.parse(xhr.responseText));
  }
};
xhr.onerror = function () { console.log('Lỗi mạng'); };
xhr.send();
```

### 2. `fetch()` (chuẩn hiện nay)

```js
fetch('api/index.php?resource=students')
  .then(res => res.json())
  .then(json => console.log(json.data))
  .catch(err => console.log(err));
```

### 3. `fetch()` kết hợp `async/await` (dễ đọc nhất)

```js
async function loadStudents() {
  try {
    const res  = await fetch('api/index.php?resource=students');
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const json = await res.json();
    console.log(json.data);
  } catch (err) {
    console.log('Lỗi:', err.message);
  }
}
```

Ngoài ra còn các thư viện như jQuery (`$.ajax`, `$.get`, `$.post`) và Axios. Chúng không bắt buộc vì `fetch` đã có sẵn trong trình duyệt.

## Gửi dữ liệu lên server

**Gửi JSON:**

```js
await fetch('api/index.php?resource=classes', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ ma_lop: 'CNTT01', ten_lop: 'Công nghệ thông tin 01' })
});
```

**Gửi cả form bằng `FormData`** (kể cả khi có tệp). Trường hợp này không tự đặt `Content-Type`, vì trình duyệt sẽ tự thêm:

```js
const fd = new FormData(document.querySelector('form'));
await fetch('save.php', { method: 'POST', body: fd });
```

## Phương thức HTTP và mã trạng thái

| Phương thức | Ý nghĩa | Ví dụ |
|---|---|---|
| GET | Đọc dữ liệu | Lấy danh sách sinh viên |
| POST | Tạo mới | Thêm lớp học |
| PUT / PATCH | Cập nhật | Sửa điểm |
| DELETE | Xóa | Xóa môn học |

| Mã | Ý nghĩa |
|---|---|
| 200 | Thành công |
| 201 | Đã tạo mới |
| 401 | Chưa đăng nhập |
| 403 | Bị từ chối (ví dụ sai token CSRF) |
| 404 | Không tìm thấy |
| 409 | Xung đột dữ liệu |
| 422 | Dữ liệu không hợp lệ |
| 500 | Lỗi server |

## Lưu ý quan trọng: `fetch` không tự báo lỗi HTTP

`fetch` chỉ rơi vào `catch` khi **lỗi mạng**. Nếu server trả 404 hoặc 500, `fetch` vẫn coi là hoàn tất, vì vậy phải tự kiểm tra:

```js
const res = await fetch(url);
if (!res.ok) throw new Error('HTTP ' + res.status);   // ok = true khi mã 200-299
const data = await res.json();
```

## Áp dụng cho dự án Quản lý điểm

### Hiện trạng

Dự án đã có sẵn backend dạng REST API tại `api/index.php`:

- Tài nguyên: `grades`, `students`, `classes`, `subjects`.
- Phương thức: GET, POST, PUT/PATCH, DELETE.
- Dữ liệu trả về dạng JSON: `{ "success": true, "data": ... }` hoặc `{ "success": false, "error": "..." }`.
- Yêu cầu đăng nhập (chưa đăng nhập trả 401).
- Kiểm tra CSRF với các thao tác thay đổi dữ liệu. Token có thể gửi trong body hoặc header `X-CSRF-Token`; lấy token qua `GET api/index.php/csrf`.
- Trang điểm hiện vẫn dùng form thông thường (tải lại trang), chưa có mã JavaScript nào gọi tới API này.

### Hàm dùng chung (đề xuất `assets/js/ajax.js`)

```js
const API  = 'api/index.php';
const CSRF = document.querySelector('input[name="csrf"]')?.value || '';

async function api(resource, { method = 'GET', params = {}, body = null, id = null } = {}) {
  const qs  = new URLSearchParams({ resource, ...(id ? { id } : {}), ...params });
  const res = await fetch(`${API}?${qs}`, {
    method,
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
    credentials: 'same-origin',
    body: body ? JSON.stringify(body) : null,
  });
  const json = await res.json();
  if (!res.ok || !json.success) throw new Error(json.error || 'Có lỗi xảy ra');
  return json;
}

// Escape trước khi chèn vào HTML để tránh XSS
const esc = s => String(s ?? '').replace(/[&<>"']/g,
  c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
```

### Ví dụ 1: tìm kiếm điểm không tải lại trang

API hỗ trợ các tham số lọc `q`, `hp`, `lop`, `xl`, `tt`, `hk`, `nh`.

```js
const form  = document.querySelector('form[method="get"]');
const tbody = document.querySelector('.table-wrap tbody');

form.addEventListener('submit', async (e) => {
  e.preventDefault();                                   // chặn tải lại trang
  const params = Object.fromEntries(new FormData(form));
  try {
    const { data } = await api('grades', { params });
    tbody.innerHTML = data.map(r => `
      <tr>
        <td>${esc(r.ma_sv)} - ${esc(r.ho_ten)}</td>
        <td>${esc(r.ma_hp)} - ${esc(r.ten_hp)}</td>
        <td>${r.hoc_ky}/${esc(r.nam_hoc)}</td>
        <td>${r.diem_qt ?? ''}</td>
        <td>${r.diem_thi ?? ''}</td>
        <td>${r.diem_tk ?? ''}</td>
        <td>${r.xep_loai ?? ''}</td>
        <td>${esc(r.trang_thai)}</td>
        <td></td>
      </tr>`).join('');
  } catch (err) {
    alert(err.message);
  }
});
```

### Ví dụ 2: xóa một dòng điểm

```js
async function xoaDiem(id, rowEl) {
  if (!confirm('Chuyển bản ghi vào thùng rác?')) return;
  try {
    const r = await api('grades', { method: 'DELETE', id, body: {} });
    rowEl.remove();
    alert(r.message);
  } catch (err) {
    alert(err.message);
  }
}
```

### Ví dụ 3: thêm điểm mới

```js
await api('grades', {
  method: 'POST',
  body: { sinhvien_id: 1, hocphan_id: 2, hoc_ky: 1,
          nam_hoc: '2025-2026', diem_qt: '8', diem_thi: '7.5' }
});
```

### Nạp tệp trong view

```html
<script src="assets/js/ajax.js" defer></script>
```

## Thực hành tốt

- **Hiển thị trạng thái đang tải**: bật biểu tượng chờ trước khi gọi, tắt trong khối `finally`.
- **Chặn bấm nhiều lần**: vô hiệu hóa nút trong lúc đang gửi.
- **Debounce khi tìm kiếm**: chỉ gọi khi người dùng ngừng gõ khoảng 300 ms.
- **Hủy yêu cầu cũ** bằng `AbortController`, để kết quả cũ không ghi đè kết quả mới.
- **Luôn báo lỗi cho người dùng**, không chỉ ghi `console.log`.
- **Giữ form thông thường làm phương án dự phòng** để trang vẫn dùng được khi JavaScript lỗi.

```js
let timer, controller;
input.addEventListener('input', () => {
  clearTimeout(timer);
  timer = setTimeout(async () => {
    controller?.abort();
    controller = new AbortController();
    const res = await fetch('?q=' + encodeURIComponent(input.value),
                            { signal: controller.signal });
    render(await res.json());
  }, 300);
});
```

## Bảo mật

- **XSS**: dùng `textContent` hoặc hàm escape khi chèn dữ liệu vào trang; không đưa dữ liệu chưa xử lý vào `innerHTML`.
- **CSRF**: mọi yêu cầu thay đổi dữ liệu (POST, PUT, DELETE) phải kèm token CSRF.
- **Kiểm tra ở server**: không tin dữ liệu từ trình duyệt; luôn kiểm tra đăng nhập, quyền và tính hợp lệ của dữ liệu ở backend.
- **CORS**: trình duyệt mặc định chỉ cho gọi AJAX tới cùng nguồn gốc (cùng domain, cổng, giao thức). Gọi sang nguồn khác thì server đích phải cho phép bằng header `Access-Control-Allow-Origin`.

## Ưu điểm và nhược điểm

| Ưu điểm | Nhược điểm |
|---|---|
| Trang mượt, phản hồi nhanh | Phụ thuộc JavaScript; tắt JavaScript thì chức năng hỏng |
| Giảm lượng dữ liệu truyền | Nút Back và URL không phản ánh trạng thái trang |
| Chỉ cập nhật phần cần thiết | Nội dung nạp bằng JavaScript khó cho SEO hơn |
| Tách rõ giao diện và dữ liệu (API) | Phải tự xử lý lỗi, trạng thái chờ và bảo mật |

