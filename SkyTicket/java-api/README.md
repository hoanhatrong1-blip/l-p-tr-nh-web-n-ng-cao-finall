# SkyTicket Java Spring Boot API

API Java dùng cho phần xử lý nâng cao của đồ án:

- `GET /api/health`
- `GET /api/flights/search?departure=HAN&arrival=SGN&date=2026-05-20&passengers=1&ticketClass=economy`
- `GET /api/flights/{id}`
- `POST /api/bookings/calculate`
- `POST /api/payments/mock`

## Chạy API

```bash
cd java-api
mvn spring-boot:run
```

API chạy ở `http://localhost:8080`.

PHP đã cấu hình `JAVA_API_URL` trong `php-app/config/config.php`. Nếu Java API chưa chạy, PHP vẫn tự tính tiền bằng fallback.
