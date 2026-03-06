# 📱 API Documentation - Sistem Absensi Acara

## Base URL
```
http://your-domain.com/api/v1/
```

## Authentication
Semua request API harus menyertakan API key di header:
```
X-API-Key: YOUR_SECRET_API_KEY_HERE
```

## Response Format
Semua response menggunakan format JSON:
```json
{
    "success": true,
    "message": "Success message",
    "timestamp": "2026-02-04T10:30:00+07:00",
    "version": "v1",
    "data": {}
}
```

## Endpoints

### 1. Events

#### GET /events
Ambil daftar semua acara

**Query Parameters:**
- `upcoming` - Filter acara yang akan datang (true/false)
- `past` - Filter acara yang sudah lewat (true/false)

**Response:**
```json
{
    "success": true,
    "message": "Events retrieved",
    "data": {
        "events": [
            {
                "id": 1,
                "event_name": "Seminar Teknologi 2026",
                "event_date": "2026-03-15",
                "event_time": "09:00:00",
                "event_location": "Gedung Serbaguna Lt.3",
                "event_description": "Seminar tentang AI",
                "created_at": "2026-02-04 10:00:00"
            }
        ],
        "total": 1
    }
}
```

#### GET /events/{id}
Ambil detail acara beserta statistik

**Response:**
```json
{
    "success": true,
    "message": "Event found",
    "data": {
        "id": 1,
        "event_name": "Seminar Teknologi 2026",
        "event_date": "2026-03-15",
        "event_time": "09:00:00",
        "event_location": "Gedung Serbaguna Lt.3",
        "stats": {
            "total_invited": 50,
            "total_attended": 35
        }
    }
}
```

---

### 2. Invitations

#### GET /invitations?event_id={id}
Ambil daftar undangan untuk acara tertentu

**Query Parameters:**
- `event_id` (required) - ID acara

**Response:**
```json
{
    "success": true,
    "message": "Invitations retrieved",
    "data": {
        "invitations": [
            {
                "id": 1,
                "event_id": 1,
                "invitation_code": "ABC123XYZ456",
                "guest_name": "John Doe",
                "guest_email": "john@example.com",
                "guest_phone": "08123456789",
                "is_checked_in": 1,
                "checkin_time": "2026-03-15 09:15:00"
            }
        ],
        "total": 50
    }
}
```

#### GET /invitations?code={code}
Ambil detail undangan berdasarkan kode

**Query Parameters:**
- `code` (required) - Kode undangan

**Response:**
```json
{
    "success": true,
    "message": "Invitation found",
    "data": {
        "id": 1,
        "invitation_code": "ABC123XYZ456",
        "guest_name": "John Doe",
        "guest_email": "john@example.com",
        "event_name": "Seminar Teknologi 2026",
        "event_date": "2026-03-15",
        "event_time": "09:00:00",
        "event_location": "Gedung Serbaguna Lt.3",
        "is_checked_in": false,
        "checkin_time": null
    }
}
```

---

### 3. Attendance

#### GET /attendance?event_id={id}
Ambil daftar kehadiran untuk acara tertentu

**Query Parameters:**
- `event_id` (required) - ID acara

**Response:**
```json
{
    "success": true,
    "message": "Attendance retrieved",
    "data": {
        "attendance": [
            {
                "id": 1,
                "invitation_id": 1,
                "event_id": 1,
                "scan_time": "2026-03-15 09:15:00",
                "guest_name": "John Doe",
                "guest_email": "john@example.com",
                "invitation_code": "ABC123XYZ456"
            }
        ],
        "total": 35
    }
}
```

---

### 4. Check-in

#### POST /checkin
Lakukan check-in untuk tamu

**Request Body:**
```json
{
    "invitation_code": "ABC123XYZ456"
}
```

**Success Response (200):**
```json
{
    "success": true,
    "message": "Check-in successful",
    "data": {
        "guest_name": "John Doe",
        "event_name": "Seminar Teknologi 2026",
        "checkin_time": "2026-03-15 09:15:00"
    }
}
```

**Error Responses:**
- **400** - Already checked in
- **404** - Invalid invitation code

---

### 5. Validate

#### POST /validate
Validasi kode undangan tanpa melakukan check-in

**Request Body:**
```json
{
    "invitation_code": "ABC123XYZ456"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Invitation is valid",
    "data": {
        "invitation_code": "ABC123XYZ456",
        "guest_name": "John Doe",
        "event_name": "Seminar Teknologi 2026",
        "event_date": "2026-03-15",
        "is_valid": true,
        "is_checked_in": false,
        "checkin_time": null
    }
}
```

---

### 6. Statistics

#### GET /stats
Ambil statistik keseluruhan sistem

**Response:**
```json
{
    "success": true,
    "message": "Overall statistics",
    "data": {
        "total_events": 10,
        "total_invitations": 500,
        "total_attendance": 350
    }
}
```

#### GET /stats/{event_id}
Ambil statistik untuk acara tertentu

**Response:**
```json
{
    "success": true,
    "message": "Event statistics",
    "data": {
        "total_invited": 50,
        "total_attended": 35,
        "attendance_percentage": 70.00
    }
}
```

---

## Error Codes

- **200** - Success
- **400** - Bad Request (parameter tidak lengkap/salah)
- **401** - Unauthorized (API key salah/tidak ada)
- **404** - Not Found (data tidak ditemukan)
- **405** - Method Not Allowed (method HTTP tidak didukung)
- **500** - Internal Server Error

## Error Response Format
```json
{
    "success": false,
    "message": "Error message description",
    "timestamp": "2026-02-04T10:30:00+07:00",
    "version": "v1"
}
```

---

## Example Usage

### cURL
```bash
# Get all events
curl -X GET "http://your-domain.com/api/v1/events" \
  -H "X-API-Key: YOUR_SECRET_API_KEY_HERE"

# Check-in
curl -X POST "http://your-domain.com/api/v1/checkin" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: YOUR_SECRET_API_KEY_HERE" \
  -d '{"invitation_code": "ABC123XYZ456"}'
```

### JavaScript (Fetch API)
```javascript
// Get events
fetch('http://your-domain.com/api/v1/events', {
  method: 'GET',
  headers: {
    'X-API-Key': 'YOUR_SECRET_API_KEY_HERE'
  }
})
.then(response => response.json())
.then(data => console.log(data));

// Check-in
fetch('http://your-domain.com/api/v1/checkin', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-API-Key': 'YOUR_SECRET_API_KEY_HERE'
  },
  body: JSON.stringify({
    invitation_code: 'ABC123XYZ456'
  })
})
.then(response => response.json())
.then(data => console.log(data));
```

### Python (requests)
```python
import requests

headers = {
    'X-API-Key': 'YOUR_SECRET_API_KEY_HERE'
}

# Get events
response = requests.get('http://your-domain.com/api/v1/events', headers=headers)
print(response.json())

# Check-in
data = {'invitation_code': 'ABC123XYZ456'}
response = requests.post('http://your-domain.com/api/v1/checkin', json=data, headers=headers)
print(response.json())
```

---

## Security Notes

1. **API Key**: Simpan API key dengan aman, jangan commit ke repository
2. **HTTPS**: Gunakan HTTPS di production untuk enkripsi data
3. **Rate Limiting**: Pertimbangkan menambahkan rate limiting untuk mencegah abuse
4. **CORS**: Konfigurasi CORS sesuai kebutuhan aplikasi Anda

---

## Mobile App Integration

API ini dirancang untuk memudahkan integrasi dengan aplikasi mobile Android/iOS. Fitur utama:

- ✅ RESTful architecture
- ✅ JSON response format
- ✅ Simple authentication dengan API key
- ✅ CORS enabled
- ✅ Dokumentasi lengkap

---

**Version**: v1  
**Last Updated**: February 4, 2026
